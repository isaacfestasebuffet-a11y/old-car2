<?php
require_once __DIR__ . '/../models/assistente.php';

/* Central de Atendimento: página do bot e as respostas (JSON) que a página pede. */
class AtendimentoController
{
    private const LIMITE_POR_HORA = 30;   // perguntas por visitante, para a conta da IA não disparar
    private const MAX_CARACTERES = 500;

    public function index(): void
    {
        $assistente = new Assistente();
        $historico = $assistente->historico();
        require __DIR__ . '/../views/atendimento.php';
    }

    public function perguntar(): void
    {
        $pergunta = (string)($_POST['pergunta'] ?? '');
        if (!mb_check_encoding($pergunta, 'UTF-8')) {
            $pergunta = mb_convert_encoding($pergunta, 'UTF-8', 'Windows-1252');
        }
        $pergunta = trim((string)preg_replace('/\s+/u', ' ', $pergunta));
        if ($pergunta === '') {
            json_saida(['erro' => 'Escreva sua pergunta.'], 422);
        }
        if (mb_strlen($pergunta) > self::MAX_CARACTERES) {
            json_saida(['erro' => 'Sua pergunta passou de ' . self::MAX_CARACTERES . ' caracteres. Tente resumir.'], 422);
        }

        $agora = time();
        $uso = array_values(array_filter($_SESSION['atendimento_uso'] ?? [], fn($t) => (int)$t > $agora - 3600));
        if (count($uso) >= self::LIMITE_POR_HORA) {
            json_saida(['erro' => 'Você fez muitas perguntas em pouco tempo. Tente de novo daqui a alguns minutos.'], 429);
        }
        $uso[] = $agora;
        $_SESSION['atendimento_uso'] = $uso;

        if (function_exists('set_time_limit')) {
            @set_time_limit(60);
        }
        $assistente = new Assistente();
        $resposta = $assistente->responder($pergunta);
        $assistente->guardarExibicao($pergunta, $resposta);
        json_saida(['ok' => true] + $resposta);
    }

    public function nova(): void
    {
        (new Assistente())->novaConversa();
        json_saida(['ok' => true]);
    }
}
