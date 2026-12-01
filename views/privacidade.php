<?php
/* Política de Privacidade (pública). O link desta página vai na tela de consentimento do Google
   ("Entrar com o Google") e no rodapé do site. Mantenha o texto igual ao que o site faz de verdade. */
$titulo = 'Política de Privacidade — OLD CAR';
$descricao = 'Quais dados o OLD CAR usa, para quê, com quem compartilha e como pedir para ver, corrigir ou apagar.';
$pagina = 'privacidade';
$css = ['legal'];
require __DIR__ . '/partials/site_header.php';
?>
<main id="conteudo" class="legal">
  <section class="legal-topo">
    <div class="wrap">
      <ol class="trilha" aria-label="Você está em"><li><a href="index.php">Início</a></li><li aria-current="page">Política de Privacidade</li></ol>
      <h1 class="pg-titulo">Política de Privacidade</h1>
      <p class="legal-data">Atualizada em 1º de dezembro de 2026.</p>
    </div>
  </section>

  <div class="wrap legal-corpo">
    <section>
      <h2>Quem somos</h2>
      <p>O OLD CAR é um site de venda de carros antigos e clássicos, feito como projeto acadêmico do Curso Técnico de Informática, em Nova Iguaçu (RJ).
         Esta página explica quais dados pessoais o site usa, para quê e quais são os seus direitos, de acordo com a Lei Geral de Proteção de Dados (LGPD, Lei nº 13.709/2018).</p>
    </section>

    <section>
      <h2>Quais dados usamos</h2>
      <ul>
        <li><b>Conta:</b> o seu nome e o seu e-mail, que você digita no cadastro ou que recebemos da sua conta Google quando você cria a conta ou entra com o Google. O site nunca recebe a sua senha do Google. Nas contas criadas com e-mail e senha, a senha fica guardada só embaralhada (como <i>hash</i>), sem como ser lida.</li>
        <li><b>Interesses e conversas:</b> os carros em que você clica em “Tenho interesse” e as mensagens que você troca com o vendedor pelo chat.</li>
        <li><b>Compras:</b> o carro, o valor e o número do pagamento. Os dados do cartão ou do Pix são digitados na página de pagamento do Asaas, e o OLD CAR não tem acesso a eles.</li>
        <li><b>Avisos de chegada:</b> o e-mail e a categoria que você informar para ser avisado quando chegar um carro.</li>
        <li><b>Central de Atendimento:</b> as perguntas feitas ao assistente ficam guardadas só durante a sua visita, para mostrar a conversa na tela.</li>
      </ul>
    </section>

    <section>
      <h2>Para que usamos</h2>
      <ul>
        <li>Criar e manter a sua conta e deixar você entrar no site.</li>
        <li>Mostrar as suas conversas com o vendedor e os seus interesses.</li>
        <li>Registrar as compras pagas pela página de pagamento do Asaas.</li>
        <li>Enviar os avisos de chegada que você pediu.</li>
      </ul>
      <p>Não vendemos nem alugamos os seus dados e não usamos os seus dados para publicidade.</p>
    </section>

    <section>
      <h2>Com quem compartilhamos</h2>
      <ul>
        <li><b>Google:</b> confirma quem você é no “Entrar com o Google” e envia ao site o seu nome e o seu e-mail.</li>
        <li><b>Asaas:</b> processa os pagamentos das compras (Pix e cartão), segundo a política de privacidade do próprio Asaas.</li>
        <li><b>Hospedagem do site:</b> o servidor onde o site e o banco de dados ficam guardados.</li>
        <li><b>Anthropic (assistente com inteligência artificial):</b> só quando a inteligência artificial da Central de Atendimento estiver ligada, as perguntas feitas ao assistente são enviadas a ela para gerar a resposta.</li>
      </ul>
    </section>

    <section>
      <h2>Cookies e dados no seu navegador</h2>
      <p>O site usa um cookie de sessão para manter você conectado e proteger os formulários contra envios falsos. Os carros favoritos (o coração) ficam guardados só no seu navegador.
         Não usamos cookies de publicidade nem de rastreamento.</p>
    </section>

    <section>
      <h2>Por quanto tempo guardamos</h2>
      <p>Os dados da conta ficam enquanto a conta existir. As conversas e as compras ficam como histórico da negociação. Se você pedir para apagar a conta, apagamos os seus dados,
         menos o registro das compras pagas, que precisa ficar guardado.</p>
    </section>

    <section>
      <h2>Seus direitos</h2>
      <p>Pela LGPD, você pode pedir para confirmar quais dados temos, ver, corrigir ou apagar os seus dados, e retirar o seu consentimento.
         Para pedir, fale com a OLD CAR pelo chat com o vendedor, em <a class="link" href="<?= rota('catalogo', 'meus_interesses') ?>">Meus interesses</a>.
         Você também pode tirar o acesso do OLD CAR à sua conta Google a qualquer momento, em <a class="link" href="https://myaccount.google.com/permissions" target="_blank" rel="noopener">myaccount.google.com/permissions</a>.</p>
    </section>

    <section>
      <h2>Segurança</h2>
      <p>O site é acessado por conexão segura (https), o painel do vendedor só abre para administradores e os formulários são protegidos contra envios falsos.</p>
    </section>

    <section>
      <h2>Mudanças nesta política</h2>
      <p>Se esta política mudar, a data no topo desta página é atualizada.</p>
    </section>
  </div>
</main>
<?php require __DIR__ . '/partials/site_footer.php'; ?>
