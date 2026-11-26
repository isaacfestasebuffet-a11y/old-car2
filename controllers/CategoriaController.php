<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/categoria.php';

// Painel: categorias que aparecem no menu, nas abas da home e nos filtros da busca.
class CategoriaController
{
    public function index(?string $erro = null): void
    {
        Auth::requireAdmin();
        $model = new Categoria();
        $categorias = $model->listarTodas();
        $editar = isset($_GET['id']) ? $model->buscarPorId((int)$_GET['id']) : null;
        $erro = $erro ?? Auth::flash('flash_erro');
        $ok = Auth::flash('flash_ok');
        require __DIR__ . '/../views/categorias.php';
    }

    public function salvar(): void
    {
        Auth::requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        $nome = mb_substr(trim((string)($_POST['nome'] ?? '')), 0, 60);
        $descricao = mb_substr(trim((string)($_POST['descricao'] ?? '')), 0, 160) ?: null;
        if (mb_strlen($nome) < 2) {
            $this->index('Informe o nome da categoria.');
            return;
        }
        $model = new Categoria();
        if ($id > 0) {
            $model->atualizar($id, $nome, $descricao);
        } else {
            $model->inserir($nome, $descricao);
        }
        $_SESSION['flash_ok'] = $id > 0 ? 'Categoria atualizada.' : 'Categoria criada. Ela já aparece no menu do site.';
        header("Location: " . rota('categoria', 'index'));
        exit;
    }

    public function toggle(): void
    {
        Auth::requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        $ativo = (int)($_POST['ativo'] ?? 1) === 1;
        if ($id > 0) {
            (new Categoria())->setAtivo($id, $ativo);
            $_SESSION['flash_ok'] = $ativo ? 'Categoria ativada.' : 'Categoria escondida do site.';
        }
        header("Location: " . rota('categoria', 'index'));
        exit;
    }
}
