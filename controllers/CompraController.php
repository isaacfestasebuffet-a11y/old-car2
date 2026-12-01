<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/compra.php';

/* "Enviar compra": o vendedor escolhe um carro e manda a proposta no chat; o cliente paga pelo Asaas (Pix ou cartão).
   escolher/enviar: só o vendedor (admin). pagar/checkout: o cliente dono da conversa. retorno: volta do Asaas. */
class CompraController
{
    // Vendedor: lista dos carros à venda para mandar como proposta na conversa
    public function escolher(): void
    {
        Auth::requireAdmin();
        $id = (int)($_GET['id'] ?? 0);
        $busca = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);

        try {
            $conversa = $id > 0 ? (new Mensagem())->conversa($id) : null;
            if (!$conversa) {
                $this->voltar(rota('chat', 'admin'), 'Conversa não encontrada.');
            }
            $carros = (new Produto())->buscarCatalogo(['q' => $busca, 'status' => 'disponivel', 'ordem' => 'relevancia', 'limite' => 200]);
        } catch (PDOException $e) {
            $this->voltar(rota('chat', 'admin', ['id' => $id]), 'Não foi possível carregar os carros agora.');
        }

        // O carro da conversa aparece primeiro
        $idCarroConversa = (int)$conversa['id_carro'];
        usort($carros, fn($a, $b) => ((int)$b['id_carro'] === $idCarroConversa) <=> ((int)$a['id_carro'] === $idCarroConversa));
        require __DIR__ . '/../views/compra_escolher.php';
    }

    // Vendedor: grava a proposta na conversa (POST; o token CSRF é conferido no index.php)
    public function enviar(): void
    {
        Auth::requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        $idCarro = (int)($_POST['id_carro'] ?? 0);
        $valor = round(numero_br($_POST['valor'] ?? 0), 2);
        $escolha = rota('compra', 'escolher', ['id' => $id]);

        if ($valor <= 0 || $valor > 99999999) {
            $this->voltar($escolha, 'Informe um valor maior que zero.');
        }
        try {
            $mensagens = new Mensagem();
            $conversa = $id > 0 ? $mensagens->conversa($id) : null;
            if (!$conversa) {
                $this->voltar(rota('chat', 'admin'), 'Conversa não encontrada.');
            }
            if ($conversa['status'] === 'cancelado') {
                $this->voltar(rota('chat', 'admin', ['id' => $id]), 'Este interesse foi cancelado. Reabra o andamento antes de mandar uma proposta.');
            }
            if ($idCarro <= 0 || !(new Estoque())->temDisponivel($idCarro)) {
                $this->voltar($escolha, 'Este carro não está disponível para venda.');
            }
            $mensagens->enviar($id, 'admin', (int)$_SESSION['usuario_id'], compra_marcador($idCarro, $valor));
            if ($conversa['status'] === 'interesse') {
                (new Interesse())->atualizarStatus($id, 'negociacao');
            }
        } catch (PDOException $e) {
            $this->voltar($escolha, 'Não foi possível enviar a proposta agora. Tente de novo.');
        }

        $_SESSION['flash_ok'] = 'Proposta de compra enviada no chat.';
        header('Location: ' . rota('chat', 'admin', ['id' => $id]));
        exit;
    }

    // Cliente (ou vendedor, só para ver): resumo da proposta e situação do pagamento.
    // Abrir esta página também confere o pagamento no Asaas (útil para o Pix, que é aprovado depois).
    public function pagar(): void
    {
        $idMsg = (int)($_GET['msg'] ?? 0);
        if (!Auth::isLoggedIn()) {
            $_SESSION['retorno'] = rota('compra', 'pagar', ['msg' => $idMsg]);
        }
        Auth::requireLogin();

        $compra = new Compra();
        $p = $this->propostaDoUsuario($compra, $idMsg);
        $ehAdmin = Auth::isAdmin();

        $estado = 'sem_pagamento';
        $pagamento = null;
        $erroMp = null;
        if (Compra::configurada()) {
            try {
                $r = $compra->conferir($p);
                $estado = $r['estado'];
                $pagamento = $r['pagamento'];
            } catch (Throwable $e) {
                error_log('OLD CAR compra (conferir): ' . $e->getMessage());
                $erroMp = 'Não foi possível consultar o Asaas agora. Atualize a página em instantes.';
            }
        }
        $situacao = $compra->situacao((int)$p['id_carro'], (string)$p['email_comprador'], (float)$p['valor']);
        $ok = Auth::flash('flash_ok');
        $erro = Auth::flash('flash_erro');
        require __DIR__ . '/../views/compra.php';
    }

    // Cliente: cria o link de pagamento no Asaas e vai para a página de pagamento deles (POST com CSRF)
    public function checkout(): void
    {
        Auth::requireLogin();
        $idMsg = (int)($_POST['msg'] ?? 0);
        $volta = rota('compra', 'pagar', ['msg' => $idMsg]);
        if (Auth::isAdmin()) {
            $this->voltar($volta, 'Só o cliente pode pagar a proposta.');
        }
        $compra = new Compra();
        $p = $this->propostaDoUsuario($compra, $idMsg);

        if (!Compra::configurada()) {
            $this->voltar($volta, 'O pagamento on-line ainda não foi configurado. Combine o pagamento com o vendedor pelo chat.');
        }
        if ($compra->situacao((int)$p['id_carro'], (string)$p['email_comprador'], (float)$p['valor']) !== 'aberta') {
            $this->voltar($volta, 'Este carro não está mais disponível para pagamento.');
        }
        try {
            $url = $compra->criarLink($p);
        } catch (Throwable $e) {
            error_log('OLD CAR compra (preferência): ' . $e->getMessage());
            $this->voltar($volta, 'Não foi possível abrir o pagamento agora. Tente de novo em instantes.');
        }
        header('Location: ' . $url);
        exit;
    }

    // Volta do Asaas (successUrl do link): confere o pagamento na API deles e mostra o resultado na página da compra.
    // Os parâmetros da volta servem só para achar o pagamento; quem decide é a resposta da API.
    public function retorno(): void
    {
        $idMsg = Compra::mensagemDaReferencia((string)($_GET['ref'] ?? ''));
        if ($idMsg <= 0) {
            $this->voltar(rota('catalogo', 'meus_interesses'), 'Não encontramos a compra deste pagamento.');
        }

        $compra = new Compra();
        try {
            $p = $compra->proposta($idMsg);
            if ($p && Compra::configurada()) {
                $r = $compra->conferir($p);
                $avisos = [
                    'aprovado'  => ['flash_ok', 'Pagamento aprovado! A compra está concluída.'],
                    'concluida' => ['flash_ok', 'Esta compra já está concluída.'],
                    'encerrada' => ['flash_ok', 'Esta proposta foi encerrada: a compra do carro foi concluída por outra proposta.'],
                    'pendente'  => ['flash_ok', 'Pagamento em análise. Assim que o Asaas confirmar, a compra é concluída aqui.'],
                    'recusado'  => ['flash_erro', 'O pagamento não foi aprovado. Você pode tentar de novo.'],
                    'sem_carro' => ['flash_erro', 'O pagamento foi aprovado, mas o carro já tinha sido vendido. O vendedor vai falar com você no chat.'],
                ];
                if (isset($avisos[$r['estado']])) {
                    $_SESSION[$avisos[$r['estado']][0]] = $avisos[$r['estado']][1];
                }
            }
        } catch (Throwable $e) {
            error_log('OLD CAR compra (retorno): ' . $e->getMessage());
            $_SESSION['flash_erro'] = 'Não foi possível confirmar o pagamento agora. Abra esta página de novo em instantes.';
        }
        header('Location: ' . rota('compra', 'pagar', ['msg' => $idMsg]));
        exit;
    }

    /* ---------- auxiliares ---------- */

    // Proposta que o usuário logado pode ver: o cliente dono da conversa ou o vendedor
    private function propostaDoUsuario(Compra $compra, int $idMsg): array
    {
        $ehAdmin = Auth::isAdmin();
        try {
            $p = $idMsg > 0 ? $compra->proposta($idMsg) : null;
        } catch (PDOException $e) {
            $p = null;
        }
        if (!$p || (!$ehAdmin && (int)$p['id_usuario'] !== (int)$_SESSION['usuario_id'])) {
            $this->voltar($ehAdmin ? rota('chat', 'admin') : rota('catalogo', 'meus_interesses'), 'Proposta de compra não encontrada.');
        }
        return $p;
    }

    private function voltar(string $destino, string $erro): void
    {
        $_SESSION['flash_erro'] = $erro;
        header('Location: ' . $destino);
        exit;
    }
}
