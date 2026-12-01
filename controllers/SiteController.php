<?php
require_once __DIR__ . '/../models/produto.php';
require_once __DIR__ . '/../models/categoria.php';
require_once __DIR__ . '/../models/alerta.php';

class SiteController
{
    public function home(): void
    {
        $produtoModel = new Produto();
        $categorias = [];
        $vitrine = [];
        $contagem = [];
        $destaque = null;
        $marcas = [];
        $limites = ['ano_min' => 1940, 'ano_max' => (int)date('Y'), 'preco_min' => 0, 'preco_max' => 0];
        $totalAtivos = 0;

        try {
            $categorias = (new Categoria())->listarAtivas();
            $contagem = $produtoModel->contarAtivosPorCategoria();
            foreach ($categorias as $cat) {
                $vitrine[(int)$cat['id']] = $produtoModel->porCategoriaVitrine((int)$cat['id'], 8);
            }
            $destaque = $produtoModel->buscarCatalogo(['destaque' => 1, 'status' => 'disponivel', 'ordem' => 'preco_desc', 'limite' => 1])[0] ?? null;
            $marcas = $produtoModel->marcas();
            $limites = $produtoModel->limites();
            $totalAtivos = array_sum($contagem);
        } catch (PDOException $e) {
            error_log('OLD CAR home: ' . $e->getMessage());
            $erroBanco = true;
        }

        $ok = Auth::flash('flash_ok');
        $erro = Auth::flash('flash_erro');
        require __DIR__ . '/../views/home.php';
    }

    // Política de Privacidade (o link dela vai na tela de consentimento do "Entrar com o Google")
    public function privacidade(): void
    {
        require __DIR__ . '/../views/privacidade.php';
    }

    // "Avise-me quando chegar": guarda o e-mail e a categoria escolhida
    public function alerta(): void
    {
        $ajax = (($_POST['ajax'] ?? '') === '1');
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $idCategoria = (int)($_POST['id_categoria'] ?? 0) ?: null;

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            $this->responder($ajax, false, 'Informe um e-mail válido, como nome@exemplo.com.');
        }
        try {
            if ($idCategoria !== null && !(new Categoria())->buscarPorId($idCategoria)) {
                $idCategoria = null;
            }
            $res = (new Alerta())->cadastrar($email, $idCategoria);
        } catch (PDOException $e) {
            $this->responder($ajax, false, 'Não foi possível salvar seu alerta agora. Tente de novo em instantes.');
        }
        $this->responder($ajax, true, $res === 'ok'
            ? 'Pronto! Vamos avisar ' . $email . ' quando chegar um clássico novo.'
            : 'Este e-mail já recebe esse alerta.');
    }

    private function responder(bool $ajax, bool $ok, string $mensagem): void
    {
        if ($ajax) {
            json_saida($ok ? ['ok' => true, 'mensagem' => $mensagem] : ['erro' => $mensagem], $ok ? 200 : 422);
        }
        $_SESSION[$ok ? 'flash_ok' : 'flash_erro'] = $mensagem;
        header('Location: index.php#alertas');
        exit;
    }
}
