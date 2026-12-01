<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/mensagem.php';
require_once __DIR__ . '/../models/interesse.php';

// Bate-papo entre o cliente e o vendedor (admin). Cada conversa nasce de um "Tenho interesse".
// O cliente conversa pela janela flutuante (página do veículo e "Meus interesses") ou pela página da conversa;
// o admin responde pela caixa de entrada do painel e é avisado pelo sino de notificações.
class ChatController
{
    /* ---------------- Cliente ---------------- */

    // Conversa do cliente sobre um dos interesses dele
    public function conversa(): void
    {
        Auth::requireLogin();
        $id = (int)($_GET['id'] ?? 0);

        if (Auth::isAdmin()) {
            header("Location: index.php?controller=chat&action=admin&id=" . $id);
            exit;
        }

        $voltar = "index.php?controller=catalogo&action=meus_interesses";
        try {
            $model = new Mensagem();
            $conversa = $id > 0 ? $model->conversa($id) : null;
            if (!$conversa || (int)$conversa['id_usuario'] !== (int)$_SESSION['usuario_id']) {
                $_SESSION['flash_erro'] = 'Conversa não encontrada.';
                header("Location: " . $voltar);
                exit;
            }
            $model->marcarLidas($id, 'usuario');
            $mensagens = $model->listar($id);
        } catch (PDOException $e) {
            $_SESSION['flash_erro'] = 'Não foi possível abrir a conversa agora.';
            header("Location: " . $voltar);
            exit;
        }

        $podeEnviar = $conversa['status'] !== 'cancelado';
        $csrf = $this->token();
        $erro = Auth::flash('flash_erro');
        require __DIR__ . '/../views/chat.php';
    }

    /* ---------------- Equipe (admin) ---------------- */

    // Caixa de entrada da equipe: lista de conversas + a conversa selecionada
    public function admin(): void
    {
        Auth::requireAdmin();
        $id = (int)($_GET['id'] ?? 0);

        $conversa = null;
        $mensagens = [];
        $conversas = [];
        try {
            $model = new Mensagem();
            if ($id > 0) {
                $conversa = $model->conversa($id);
                if ($conversa) {
                    $model->marcarLidas($id, 'admin');
                    $mensagens = $model->listar($id);
                }
            }
            // A lista vem depois de marcar como lida, para o contador já refletir a abertura
            $conversas = $model->conversasAdmin();
        } catch (PDOException $e) {
            $erro = 'Não foi possível carregar as conversas agora.';
        }

        $csrf = $this->token();
        $erro = $erro ?? Auth::flash('flash_erro');
        require __DIR__ . '/../views/admin_chat.php';
    }

    /* ---------------- Serviço comum (cliente e admin) ---------------- */

    // Envia uma mensagem. Responde JSON quando vem de ajax=1; senão volta para a conversa.
    public function enviar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=catalogo&action=meus_interesses");
            exit;
        }

        $ajax = (($_POST['ajax'] ?? '') === '1');
        $id = (int)($_POST['id'] ?? 0);

        if (!Auth::isLoggedIn()) {
            $this->saida($ajax, ['erro' => 'Sua sessão expirou. Faça login novamente.'], 401, "index.php?controller=auth&action=form");
        }

        $papel = Auth::isAdmin() ? 'admin' : 'usuario';
        $volta = $papel === 'admin'
            ? "index.php?controller=chat&action=admin&id=" . $id
            : "index.php?controller=chat&action=conversa&id=" . $id;

        if (!$this->tokenValido((string)($_POST['csrf'] ?? ''))) {
            $this->saida($ajax, ['erro' => 'Sessão inválida. Recarregue a página e tente de novo.'], 403, $volta);
        }

        $msg = null;
        try {
            $model = new Mensagem();
            $conversa = $id > 0 ? $model->conversa($id) : null;
            if (!$conversa || ($papel === 'usuario' && (int)$conversa['id_usuario'] !== (int)$_SESSION['usuario_id'])) {
                $this->saida($ajax, ['erro' => 'Conversa não encontrada.'], 404, "index.php?controller=catalogo&action=meus_interesses");
            }
            if ($papel === 'usuario' && $conversa['status'] === 'cancelado') {
                $this->saida($ajax, ['erro' => 'Este interesse foi cancelado e não recebe novas mensagens.'], 409, $volta);
            }
            // O marcador de proposta só é gravado pelo "Enviar compra" (CompraController); digitado no chat, não vale
            if (compra_ler((string)($_POST['texto'] ?? ''))) {
                $this->saida($ajax, ['erro' => 'Use o botão “Enviar compra” para mandar uma proposta.'], 422, $volta);
            }
            $msg = $model->enviar($id, $papel, (int)$_SESSION['usuario_id'], (string)($_POST['texto'] ?? ''));
            if (!$msg) {
                $this->saida($ajax, ['erro' => 'Escreva uma mensagem antes de enviar.'], 422, $volta);
            }
            // Quem escreve já viu o que o outro lado mandou antes
            $model->marcarLidas($id, $papel);
            // A primeira resposta do vendedor coloca o interesse "em negociação"
            if ($papel === 'admin' && $conversa['status'] === 'interesse') {
                (new Interesse())->atualizarStatus($id, 'negociacao');
            }
        } catch (PDOException $e) {
            $this->saida($ajax, ['erro' => 'Não foi possível enviar sua mensagem agora.'], 500, $volta);
        }

        $this->saida($ajax, ['ok' => true, 'mensagem' => $this->formatar($msg, $conversa)], 200, $volta);
    }

    // Mensagens novas de uma conversa (atualização automática da tela). JSON.
    public function mensagens(): void
    {
        if (!Auth::isLoggedIn()) {
            $this->json(['erro' => 'login'], 401);
        }

        $id = (int)($_GET['id'] ?? 0);
        $apos = max(0, (int)($_GET['apos'] ?? 0));
        $papel = Auth::isAdmin() ? 'admin' : 'usuario';

        try {
            $model = new Mensagem();
            $conversa = $id > 0 ? $model->conversa($id) : null;
            if (!$conversa || ($papel === 'usuario' && (int)$conversa['id_usuario'] !== (int)$_SESSION['usuario_id'])) {
                $this->json(['erro' => 'Conversa não encontrada.'], 404);
            }
            $model->marcarLidas($id, $papel);
            $novas = $model->listar($id, $apos);
        } catch (PDOException $e) {
            $this->json(['erro' => 'indisponivel'], 500);
        }

        $lista = [];
        foreach ($novas as $m) {
            $lista[] = $this->formatar($m, $conversa);
        }
        $this->json(['mensagens' => $lista, 'status' => $conversa['status']]);
    }

    // Dados do sino de notificações da equipe. JSON.
    public function notificacoes(): void
    {
        if (!Auth::isAdmin()) {
            $this->json(['erro' => 'acesso negado'], 403);
        }

        try {
            $resumo = (new Mensagem())->resumoAdmin(5);
            $interesses = (new Interesse())->contarAbertos();
        } catch (PDOException $e) {
            $this->json(['erro' => 'indisponivel'], 500);
        }

        $this->json([
            'naoLidas'   => $resumo['naoLidas'],
            'interesses' => $interesses,
            'total'      => $resumo['naoLidas'] + $interesses,
            'itens'      => $resumo['itens'],
        ]);
    }

    /* ---------------- Auxiliares ---------------- */

    private function formatar(array $m, array $conversa): array
    {
        $t = strtotime((string)$m['data_envio']);
        $saida = [
            'id'        => (int)$m['id_mensagem'],
            'remetente' => (string)$m['remetente'],
            'texto'     => (string)$m['texto'],
            'hora'      => $t ? date('H:i', $t) : '',
            'dia'       => $t ? date('d/m/Y', $t) : '',
        ];
        // Proposta de compra do vendedor: o chat mostra um cartão com o carro e os botões
        $dados = $m['remetente'] === 'admin' ? compra_ler((string)$m['texto']) : null;
        if ($dados) {
            require_once __DIR__ . '/../models/compra.php';
            $cartao = (new Compra())->cartao((int)$m['id_mensagem'], $dados, (string)$conversa['email_usuario']);
            $saida['texto'] = 'Proposta de compra';
            if ($cartao) {
                $saida['compra'] = $cartao;
            }
        }
        return $saida;
    }

    private function token(): string
    {
        return chat_csrf();
    }

    private function tokenValido(string $t): bool
    {
        return chat_csrf_valido($t);
    }

    private function json(array $dados, int $codigo = 200): void
    {
        json_saida($dados, $codigo);
    }

    // Resposta do envio: JSON (ajax) ou volta para a página com aviso de erro
    private function saida(bool $ajax, array $dados, int $codigo, string $destino): void
    {
        if ($ajax) {
            $this->json($dados, $codigo);
        }
        if (!empty($dados['erro'])) {
            $_SESSION['flash_erro'] = $dados['erro'];
        }
        header("Location: " . $destino);
        exit;
    }
}
