# OLD CAR — carros antigos e clássicos à venda

Site de vendas de carros antigos com 40 veículos (10 coupés, 10 sedãs, 10 caminhonetes e 10 furgões),
cada um com 3 fotos, ficha técnica e descrição. O cliente escolhe o carro, clica em **Tenho interesse**
e o **bate-papo com o vendedor** abre na própria página do veículo. O vendedor (admin) responde pelo painel.

Feito em **PHP 8 + MySQL/MariaDB + HTML, CSS e JavaScript puros** (sem framework), no mesmo padrão do site anterior
(`index.php?controller=...&action=...`, pastas `controllers/`, `models/`, `views/`, `config/`).

**Site no ar:** https://old-car.free.nf

| Projeto escolar | |
|---|---|
| Equipe | Bryan Isaac e Gustavo Furtado |
| Curso e turma | Curso Técnico de Informática — RGI61 |
| Professores | Bruno Henrique e Matheus |
| Escola | 3D Colégio — 2026 |

**Documentação completa** (normas da ABNT, em PDF): [`docs/Documentacao_OLD-CAR_ABNT.pdf`](docs/Documentacao_OLD-CAR_ABNT.pdf).

**Diagramas do projeto** (casos de uso, classes, sequência, MER, DER, MVC, 5W2H, paleta e wireframes): pasta [`docs/diagramas/`](docs/diagramas/).

**Neste guia:**
[Como rodar no XAMPP](#como-rodar-no-xampp) ·
[Acessos](#acessos) ·
[Como usar o site](#como-usar-o-site-passo-a-passo) ·
[Login com Google (passo a passo)](#login-com-google-passo-a-passo) ·
[Pagamento com Asaas](#pagamento-com-asaas-passo-a-passo) ·
[Antes de subir para o GitHub](#antes-de-subir-para-o-github) ·
[O que tem no site](#o-que-tem-no-site) ·
[Estrutura](#estrutura)

---

## Como rodar no XAMPP

1. Copie a pasta `old-car2` para `C:\xampp\htdocs\` (ou `/Applications/XAMPP/htdocs/` no Mac).
2. Abra o **XAMPP Control Panel** e ligue **Apache** e **MySQL**.
3. Acesse `http://localhost/phpmyadmin` → aba **Importar** → escolha o arquivo **`oldcar_db.sql`** → **Executar**.
   O script cria o banco `old-car` do zero, com as tabelas, as categorias, os 40 carros e as 120 fotos.
4. Abra `http://localhost/old-car2/`.

> O arquivo `.env` é opcional. No XAMPP padrão (usuário `root` sem senha) o site conecta sozinho.
> Se o seu MySQL tiver senha, copie `.env.example` para `.env` e preencha `DB_USER` e `DB_PASS`.
> O mesmo `.env` guarda as chaves do login com Google (veja [Login com Google](#login-com-google-passo-a-passo)).

**Importante:** as fotos dos carros e o vídeo da página inicial são carregados da internet
(Wikimedia Commons e Pexels). Sem internet o site funciona, mas aparecem quadros vazios no lugar das fotos.

## Acessos

| Perfil | E-mail | Senha |
|---|---|---|
| Administrador (vendedor) | `OldcarAdmin@gmail.com` | `Oldcar@2211` |
| Cliente de demonstração | `cliente.demo@oldcar.com.br` | `Demo@2211` |

- A senha do administrador fica no banco **só como hash bcrypt** (`password_hash`), nunca em texto.
- O e-mail é comparado em minúsculas, então `OldcarAdmin@gmail.com` e `oldcaradmin@gmail.com` funcionam.
- O cliente de demonstração já tem um interesse no **Dodge Charger Daytona** com uma conversa de exemplo.
  Antes de publicar o site, apague esse usuário pelo phpMyAdmin (tabela `usuario`) ou troque a senha dele.
- Novos clientes criam conta em **Criar conta**. O cadastro público nunca cria administrador.

## Como usar o site (passo a passo)

### Para quem quer comprar (cliente)

#### 1. Criar uma conta
1. Clique em **Criar conta**, no alto da página (no celular, abra o menu ☰).
2. Escolha um dos dois jeitos:
   - **Criar conta com o Google**: escolha sua conta Google, e o nome e o e-mail vêm dela. Esse botão funciona depois que
     as chaves do Google forem configuradas (veja [Login com Google](#login-com-google-passo-a-passo)).
   - **Digitando**: preencha nome, e-mail (por exemplo, o seu Gmail), senha (pelo menos 6 caracteres) e a confirmação
     da senha, e clique em **Criar conta**.
3. Você já entra logado no site. Para voltar depois, clique em **Entrar** e use o mesmo e-mail e senha, ou **Entrar com o Google**.

#### 2. Entrar e sair
1. Clique em **Entrar**, no alto da página.
2. Clique em **Entrar com o Google**, ou digite e-mail e senha e clique em **Entrar**.
   O ícone de olho no campo de senha mostra o que você digitou.
3. Se o e-mail ainda não tiver cadastro, o site leva você para **Criar conta** com o e-mail já preenchido.
4. Para sair, clique em **Sair**, no alto da página.

#### 3. Encontrar um carro
1. Na página inicial, use a busca rápida (categoria, marca, ano e preço), ou clique em **Todos** ou em uma categoria no menu.
2. Na página de busca, filtre por categoria, marca, ano, preço, câmbio, combustível, cor e status, e escolha a ordem.
3. Clique no coração de um carro para salvá-lo nos favoritos. O botão **Favoritos** mostra só os carros salvos
   (eles ficam guardados neste navegador).
4. Clique no carro para abrir a página dele: 3 fotos, ficha técnica, história do modelo e simulador de parcelas.

#### 4. Comprar um carro
A compra é combinada com o vendedor pelo chat e paga pelo **Asaas** (Pix ou cartão em até 12x).
1. Na página do carro, clique em **Tenho interesse**.
   Se você ainda não entrou na sua conta, o site pede para entrar ou criar conta e depois volta para o mesmo carro.
2. O vendedor recebe o aviso na hora, e aparece o botão **Conversar com o vendedor**.
3. Pelo chat, tire suas dúvidas (documentação, estado do carro, mais fotos) e combine a visita
   (os carros ficam em Nova Iguaçu, RJ) e o valor.
4. Quando vocês combinam, o vendedor manda uma **proposta de compra** no chat: um cartão com o carro, o valor e dois botões,
   **Continuar no chat** e **Ir para a compra**.
5. Em **Ir para a compra**, confira o resumo e clique em **Ir para o pagamento**. Na página de pagamento do Asaas, escolha
   **Pix** ou **cartão de crédito** (em até 12x) e pague. No fim você volta para o OLD CAR.
6. Com o pagamento aprovado, a compra é concluída sozinha: o carro passa a aparecer como **vendido**, o seu interesse
   muda para **Vendido** e o chat recebe o aviso do pagamento. No Pix, se a aprovação demorar, abra a página da compra
   de novo (ou clique em **Atualizar situação**).

> Se o carro estiver **reservado** ou **vendido**, o botão fica desligado. Veja os carros parecidos na mesma página
> ou peça um aviso de chegada (passo 6).

#### 5. Falar com o vendedor
O contato com a loja é feito pelo chat de cada carro.
1. Na página de um carro em que você já clicou em **Tenho interesse**, clique em **Conversar com o vendedor**.
   A janela de conversa abre no canto da tela.
2. Escreva a mensagem e envie. As respostas aparecem sozinhas, sem precisar recarregar a página.
3. Para ver todas as suas conversas, clique em **Meus interesses**, no alto da página.
   Um número ao lado do menu mostra quantas mensagens novas chegaram.
4. Em **Meus interesses**, o botão **Ver conversa** abre o chat em tela cheia.

#### 6. Pedir aviso quando chegar um carro
1. Na página inicial, desça até **Procurando um modelo que ainda não está aqui?**
2. Digite seu e-mail, escolha a categoria (ou **Qualquer categoria**) e clique em **Criar alerta**.
3. O pedido aparece para o vendedor em **Painel → Clientes e alertas**, e ele avisa você quando chegar um carro.

### Para o vendedor (administrador)
1. Entre com o e-mail e a senha do administrador (tabela [Acessos](#acessos)).
   Contas de administrador entram só com e-mail e senha, nunca pelo Google.
2. **Conversas:** responda os clientes. A primeira resposta muda o interesse para **Em negociação**.
   O campo **Andamento** muda o status da negociação.
   - **Enviar compra** (botão laranja no topo da conversa, só o vendedor vê): abre a lista dos carros à venda, com busca.
     Ao lado de cada carro há o valor da proposta (vem com o preço do anúncio e pode ser mudado para o valor combinado)
     e o botão **Enviar compra**. O carro escolhido vai para o chat como proposta, e o cliente paga pelo Asaas.
     Quando o pagamento é aprovado, a venda é registrada sozinha, igual ao registro manual do passo 3.
     O link **Ver situação do pagamento**, no cartão da proposta, mostra se já foi pago.
3. **Negociações:** veja todos os interesses. Clique no ícone de cifrão (**$**) de um interesse para registrar a venda
   (cliente, carro e valor). O carro sai do estoque e aparece como vendido no site.
4. **Veículos:** cadastre ou edite carros, com até 3 fotos (por link ou envio de arquivo).
5. **Visão geral**, **Estoque**, **Relatórios**, **Clientes e alertas** e **Categorias** completam o painel.

## O que tem no site

**Página inicial**
- Abertura com o carro que se aproxima conforme a página rola (96 quadros desenhados em `<canvas>`,
  sincronizados com a rolagem, reaproveitados do site antigo), marcadores de detalhe e textos que entram e saem.
- Busca rápida sobreposta à abertura (categoria, marca, ano e preço).
- Vitrine em abas por categoria com indicador animado, cards com favorito (coração), ficha e preço.
- Categorias com fotos em parallax, seção com vídeo de fundo (pausável), “Como funciona” em 4 passos,
  destaque da garagem e formulário de **alerta de chegada**.

**Busca de veículos** (inspirada na Webmotors)
- Filtros por categoria, marca, ano (de/até), preço (mín./máx.), câmbio, combustível, cor e status.
- Ordenação, filtros aplicados em “chips” removíveis, “só favoritos” e gaveta de filtros no celular.

**Página do veículo**
- Galeria com 3 fotos (setas, miniaturas, arrastar no celular, tela cheia com teclado) e crédito de cada foto.
- Ficha técnica, descrição com a história do modelo, simulador de parcelas e veículos parecidos.
- **Tenho interesse** → o interesse é registrado sem recarregar a página e aparece o botão
  **Conversar com o vendedor**, que abre a janela de bate-papo.

**Bate-papo cliente ↔ vendedor**
- Janela flutuante na página do carro e em **Meus interesses**; versão em tela cheia.
- Mensagens novas chegam sozinhas (a cada 4 s com a conversa aberta), aviso de não lidas no menu.
- O vendedor responde em **Painel → Conversas** (caixa de entrada, respostas rápidas, andamento do interesse)
  e é avisado pelo sino de notificações. A primeira resposta coloca o interesse “em negociação”.

**Painel do vendedor (só administrador)**
- Visão geral (números, faturamento por mês, conversas e interesses recentes), Conversas, Negociações
  (interesses e vendas), Veículos (cadastro com até 3 fotos por link ou envio de arquivo), Clientes e alertas,
  Estoque, Relatórios (com impressão) e Categorias.
- Todas as páginas do painel verificam no servidor se o usuário é administrador (`Auth::requireAdmin()`).

## Estrutura

```
old-car2/
├─ index.php              roteador (controller/action) + verificação de CSRF nas ações que mudam dados
├─ oldcar_db.sql          banco completo para importar no phpMyAdmin
├─ config/                .env, conexão PDO, sessão/perfis, funções de apoio, login com Google
├─ controllers/           Site, Catalogo, Auth, Usuario, Chat, Compra, Atendimento, Produto, Venda, Cliente, Entrada, Relatorio, Categoria
├─ models/                produto (carros + fotos), categoria, interesse, mensagem, compra (Asaas), assistente (bot),
│                         cliente, estoque, venda, usuario, alerta
├─ views/                 páginas do site, do painel e partes reutilizadas (views/partials)
├─ public/assets/
│  ├─ css/                oc-core (base), site, home, car-scroll, catalogo, veiculo, conversa (chat), compra, atendimento, interesses, login, admin-*
│  ├─ js/                 oc-ui, home, car-scroll, catalogo, veiculo, conversa (chat), atendimento, notificacoes, dashboard, produtos, painel
│  ├─ fonts/              Archivo (licença OFL)
│  ├─ img/                ícone e imagem padrão
│  └─ anim/car-scroll/    96 quadros da abertura
└─ uploads/               fotos enviadas pelo painel (a execução de PHP fica bloqueada nesta pasta)
```

### Banco de dados (`old-car`)
`usuario`, `categoria`, `carros`, `carro_fotos` (3 fotos por carro, com crédito e link da fonte), `estoque`,
`clientes`, `interesses`, `mensagens` (bate-papo), `vendas` e `alertas`. Chaves estrangeiras com `ON DELETE CASCADE`
onde faz sentido (excluir um carro apaga fotos, interesses e conversas dele; carros com venda não podem ser excluídos).

## Segurança
- Senhas com `password_hash` / `password_verify`; sessão renovada no login (`session_regenerate_id`).
- Formulários que mudam dados só aceitam POST com token CSRF; o chat usa um token próprio.
- Consultas com PDO e parâmetros (sem SQL montado com texto do usuário); saída com `htmlspecialchars`.
- Upload de fotos: só JPG/PNG/WEBP até 4 MB, tipo real conferido, nome aleatório e PHP desligado em `uploads/`.
- `.htaccess` bloqueia `.env`, `.sql`, `.md` e o acesso direto às pastas `config/`, `controllers/`, `models/` e `views/`.

## Login com Google (passo a passo)

As telas **Entrar** e **Criar conta** já têm os botões **Entrar com o Google** e **Criar conta com o Google**,
e o código que conversa com a API do Google já está pronto. **O projeto vem sem as chaves do Google**, de propósito:
cada pessoa que baixa o projeto cria as suas e coloca no arquivo `.env`, que nunca vai para o GitHub.

Sem as chaves, o botão aparece, mas quem clica volta para a tela com o aviso
*“O acesso com Google ainda não foi configurado neste site”*. Siga os passos abaixo para ele funcionar.
É de graça e não precisa de cartão de crédito.

### Como funciona
1. A pessoa clica no botão. O site manda ela para a página de login do Google, junto com o **ID do cliente** do site.
2. Ela escolhe a conta Google e aceita compartilhar nome e e-mail com o OLD CAR.
3. O Google devolve a pessoa para o **endereço de retorno** do site (`google_callback`), com um código de uso único.
4. O servidor troca esse código por um token usando a **chave secreta**. Essa parte acontece entre o servidor e o Google,
   sem passar pelo navegador. Com o token, o site lê o nome e o e-mail da pessoa.
5. Se o e-mail já tem conta, a pessoa entra. Se não tem, o site cria uma conta de cliente na hora.

Para isso você precisa de duas chaves, que o Google gera para o seu site:
- **ID do cliente** (`GOOGLE_CLIENT_ID`): identifica o site. Termina em `.apps.googleusercontent.com`.
- **Chave secreta do cliente** (`GOOGLE_CLIENT_SECRET`): prova que o pedido vem do seu servidor. Começa com `GOCSPX-`.
  **Nunca mostre essa chave para ninguém nem coloque no código.**

### Antes de começar: descubra o endereço de retorno
O Google só devolve a pessoa para um endereço cadastrado, e ele precisa ser **exatamente igual**.
1. Abra a tela **Entrar** do site no navegador e copie o endereço da barra. Por exemplo:
   `http://localhost/old-car2/index.php?controller=auth&action=form`
2. Troque o final `action=form` por `action=google_callback`. Fica assim:
   `http://localhost/old-car2/index.php?controller=auth&action=google_callback`

| Se o site abre em… | O endereço de retorno é… |
|---|---|
| `http://localhost/old-car2/` | `http://localhost/old-car2/index.php?controller=auth&action=google_callback` |
| `http://localhost/old-car2/old-car2/` | `http://localhost/old-car2/old-car2/index.php?controller=auth&action=google_callback` |

> Cuidado com as diferenças: `http` × `https`, `localhost` × `127.0.0.1` e o nome da pasta.
> Qualquer letra diferente faz o Google recusar o login.

### Passo 1: criar um projeto no Google Cloud
1. Acesse <https://console.cloud.google.com> e entre com a sua conta Google.
   Na primeira vez, aceite os termos de serviço.
2. No alto da tela, clique no seletor de projetos e depois em **Novo projeto** (*New project*).
3. Em **Nome do projeto**, escreva `OLD CAR` e clique em **Criar**.
4. Quando terminar, confira se o projeto **OLD CAR** está selecionado no alto da tela.

### Passo 2: configurar a tela de permissão
É a tela que o Google mostra dizendo que o app OLD CAR quer acessar seu nome e e-mail.
1. Abra o menu ☰ → **APIs e serviços** → **Tela de permissão OAuth** (*OAuth consent screen*).
   Nas versões novas do console, essa área se chama **Google Auth Platform**. Clique em **Começar** (*Get started*).
2. **Informações do app:** em **Nome do app**, escreva `OLD CAR`. Em **E-mail de suporte do usuário**,
   escolha o seu e-mail. Clique em **Próxima**.
3. **Público** (*Audience*): escolha **Externo** (*External*) e clique em **Próxima**.
4. **Informações de contato:** digite o seu e-mail e clique em **Próxima**.
5. Marque que concorda com a política de dados do Google, clique em **Continuar** e depois em **Criar**.
6. Abra **Público** (*Audience*). Em **Usuários de teste** (*Test users*), clique em **Adicionar usuários** (*Add users*),
   coloque os e-mails que vão testar o login (o seu, o da equipe e o do professor) e clique em **Salvar**.

> Enquanto o app estiver no modo **Teste**, só os e-mails da lista de usuários de teste conseguem entrar (até 100).
> Não precisa ativar nenhuma API nem adicionar escopos: o site só pede `openid`, `email` e `profile`, que já vêm liberados.

### Passo 3: criar o ID do cliente e a chave secreta
1. Abra o menu ☰ → **APIs e serviços** → **Credenciais** → **Criar credenciais** → **ID do cliente OAuth**.
   No **Google Auth Platform**, o caminho é **Clientes** (*Clients*) → **Criar cliente** (*Create client*).
2. Em **Tipo de aplicativo**, escolha **Aplicativo da Web** (*Web application*).
3. Em **Nome**, escreva `OLD CAR - XAMPP`.
4. **Origens JavaScript autorizadas:** pode deixar vazio.
5. **URIs de redirecionamento autorizados:** clique em **Adicionar URI** e cole o endereço de retorno
   (veja [Antes de começar](#antes-de-começar-descubra-o-endereço-de-retorno)).
6. Clique em **Criar**.
7. O Google mostra o **ID do cliente** e a **Chave secreta do cliente**. Copie os dois agora,
   ou clique em **Baixar JSON** e guarde o arquivo fora da pasta do projeto.
   Depois que essa janela fecha, o Google pode não mostrar a chave secreta de novo.
   Se você perder a chave, crie outra no mesmo cliente.

> As mudanças no Google podem levar de alguns minutos a algumas horas para valer.
> Se der erro logo depois de criar, espere um pouco e tente de novo.

### Passo 4: colocar as chaves no arquivo `.env`
1. Na pasta do site (a mesma onde está o `index.php`), faça uma cópia do arquivo `.env.example` e renomeie a cópia para `.env`.
   - **No VS Code:** clique com o botão direito em `.env.example` → **Copiar**, depois **Colar**, e renomeie a cópia para `.env`.
   - **No PowerShell, dentro da pasta do site:** `Copy-Item .env.example .env`
   - O nome tem que ser exatamente `.env`, sem `.txt` no final. Se usar o Bloco de Notas, em **Salvar como**
     escolha **Todos os arquivos** para ele não salvar como `.env.txt`.
2. Abra o `.env` e preencha as duas linhas do Google, sem aspas e sem espaços:
   ```
   GOOGLE_CLIENT_ID=cole-aqui-o-id-do-cliente
   GOOGLE_CLIENT_SECRET=cole-aqui-a-chave-secreta
   ```
3. A linha `GOOGLE_REDIRECT_URI` pode ficar vazia: o site monta o endereço de retorno sozinho.
   Só preencha se o Google mostrar o erro `redirect_uri_mismatch`, colando o mesmo endereço que você cadastrou no Passo 3.
4. Salve o arquivo. Não precisa reiniciar o Apache.

### Passo 5: testar
1. Abra a tela **Entrar** e clique em **Entrar com o Google**.
2. Escolha uma conta que esteja na lista de usuários de teste.
   Se aparecer o aviso *“O Google não verificou este app”*, clique em **Continuar**. Isso é normal no modo de teste.
3. Você volta para o site já logado. Na primeira vez com um e-mail novo, a conta de cliente é criada sozinha.
4. Teste também o botão **Criar conta com o Google**, na tela **Criar conta**.

### Se der erro
| O que aparece | O que fazer |
|---|---|
| No site: *“O acesso com Google ainda não foi configurado neste site”* | O site não achou as chaves. Confira se o arquivo se chama `.env` (e não `.env.txt` ou `.env.example`), se está na mesma pasta do `index.php` e se as linhas começam com `GOOGLE_CLIENT_ID=` e `GOOGLE_CLIENT_SECRET=`. |
| No Google: **Erro 400: redirect_uri_mismatch** | O endereço de retorno cadastrado é diferente do site. Compare letra por letra (veja [Antes de começar](#antes-de-começar-descubra-o-endereço-de-retorno)), corrija no Google Cloud e espere alguns minutos. |
| No Google: **Erro 403: access_denied** | O e-mail não está na lista de usuários de teste. Adicione no Passo 2, item 6. |
| No Google: **Erro 401: invalid_client** | O ID do cliente no `.env` está errado ou incompleto. Copie de novo do Google Cloud. |
| No site: *“A Google não confirmou o acesso”* | A chave secreta está errada, ou o PHP não conseguiu acessar a internet. Confira a chave e se a extensão `curl` está ligada no `php.ini` do XAMPP. |
| No site: *“Contas de administrador entram apenas com e-mail e senha”* | Isso é de propósito, por segurança. O administrador entra pelo formulário de e-mail e senha. |

### Quando publicar o site na internet
1. No mesmo cliente OAuth (Passo 3), adicione outro URI de redirecionamento com o endereço do site publicado, com `https`.
   No OLD CAR publicado: `https://old-car.free.nf/index.php?controller=auth&action=google_callback`
2. Coloque as chaves no arquivo `.env` direto no servidor da hospedagem (pelo gerenciador de arquivos ou FTP).
   Ele não vai pelo GitHub. Preencha também `GOOGLE_REDIRECT_URI` com o mesmo endereço do item 1, para o site
   não depender de descobrir sozinho se está em `http` ou `https`.
3. Para qualquer pessoa conseguir entrar, e não só os usuários de teste, abra **Público** (*Audience*) no Google Cloud
   e clique em **Publicar app** (*Publish app*). Como o site só pede nome e e-mail, o Google normalmente não exige a verificação do app.

### Onde fica no código
| Arquivo | O que faz |
|---|---|
| `.env.example` | Modelo do `.env`, com os campos do Google **vazios**. É o único arquivo de configuração que vai para o GitHub. |
| `config/env.php` | Lê o arquivo `.env`. |
| `config/google.php` | Pega `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` e `GOOGLE_REDIRECT_URI` do `.env` (ficam vazios se não houver `.env`) e monta o endereço de retorno. |
| `controllers/AuthController.php` | `google()` manda a pessoa para o Google. `google_callback()` confere o código de segurança (`state`), troca o código pelo token, lê nome e e-mail e entra ou cria a conta. |
| `views/partials/google_btn.php` | O botão do Google, usado em `views/login.php` e `views/cadastro.php`. |
| `views/cadastro.php` e `controllers/UsuarioController.php` | O cadastro com o botão do Google e o formulário com nome, e-mail, senha e confirmação. |

## Pagamento com Asaas (passo a passo)

### Como funciona
1. O vendedor manda a proposta no chat pelo botão **Enviar compra**. Ela fica gravada como uma mensagem do vendedor
   com o código `[[compra:ID_DO_CARRO:VALOR]]`, e o chat mostra um cartão no lugar do código.
   Só esse botão grava o código: se alguém digitar o código no chat, a mensagem é recusada.
2. Em **Ir para o pagamento**, o site cria um **link de pagamento** no Asaas com o carro, o valor e a referência
   `oc-msg-NÚMERO_DA_MENSAGEM` (vale para uma venda só) e manda o cliente para a página de pagamento do Asaas,
   onde ele informa os dados e paga com **Pix** ou **cartão de crédito em até 12x**.
3. Na volta, e sempre que a página da compra abre, o site pergunta ao Asaas como está o pagamento daquela proposta.
   Só vale pagamento **confirmado** (`CONFIRMED` ou `RECEIVED`) no **valor da proposta** (no cartão parcelado, a soma das parcelas).
   Aí o site registra a venda (estoque, venda, cliente e interesse), igual ao registro manual do painel, e avisa no chat.
   Conferir de novo não duplica nada.
4. Não precisa de tabela nova no banco: quem guarda o pagamento é o Asaas, e a referência liga o pagamento à proposta.

### Passo 1: criar a conta de teste e a chave
1. Crie uma conta em [sandbox.asaas.com](https://sandbox.asaas.com) (é o ambiente de teste, separado da conta de verdade).
2. Em **Integrações** > **Chaves de API**, gere uma chave. A chave de teste começa com `$aact_hmlg_`.
3. (Opcional) Em **Minha Conta** > **Informações**, cadastre o site (`https://old-car.free.nf`). Com o site cadastrado,
   o Asaas volta sozinho para a página da compra depois do pagamento. Sem ele, o pagamento funciona igual, e o cliente
   volta pelo botão **Atualizar situação** da página da compra.

### Passo 2: colocar no `.env`
No `.env` do servidor (e no do XAMPP, se for testar no computador):
```
ASAAS_API_KEY=cole-aqui-a-chave-de-teste
APP_URL=https://old-car.free.nf
```
A chave fica só no `.env` e nunca vai para o GitHub. Sem ela, a proposta aparece no chat, mas o pagamento on-line fica desligado.
Com a chave de teste, o site usa o endereço de teste do Asaas e a página da compra avisa que nenhum valor real é cobrado.

### Passo 3: testar uma compra
1. Com a conta do vendedor, mande uma proposta na conversa de um cliente (**Enviar compra**).
2. Com a conta do cliente, clique em **Ir para a compra** e em **Ir para o pagamento**.
3. Na página do Asaas, preencha os dados e escolha Pix ou cartão.
4. No ambiente de teste, um Pix fica aguardando: para simular o recebimento, abra a cobrança no painel do sandbox
   do Asaas e confirme o pagamento (ou use a opção de simular pagamento do sandbox).
5. De volta à página da compra (ou clicando em **Atualizar situação**), a página mostra **Compra concluída**,
   o chat recebe o aviso e o carro aparece como vendido.

### Limites
- **Avisos automáticos (webhooks):** o Asaas pode avisar o servidor sozinho, mas a hospedagem gratuita (InfinityFree)
  bloqueia esse tipo de chamada. Por isso o site confere o pagamento na volta do cliente e sempre que a página da compra abre.
- **XAMPP:** o Asaas não volta para `localhost`. No computador, depois de pagar, abra a página da compra de novo.
- **Dinheiro de verdade:** só com uma chave de produção (`$aact_prod_`), da conta real do Asaas. Como os carros do site
  são de um projeto escolar, use apenas a chave de teste.

### Onde fica no código
| Arquivo | O que faz |
|---|---|
| `controllers/CompraController.php` | `escolher` e `enviar` (o vendedor manda a proposta), `pagar` (resumo e situação), `checkout` (cria o link de pagamento e manda para o Asaas) e `retorno` (volta do Asaas). |
| `models/compra.php` | Lê a proposta, fala com a API do Asaas (`/paymentLinks` e `/payments`) e registra a venda. |
| `views/compra_escolher.php` e `views/compra.php` | A lista de carros do vendedor e a página da compra do cliente. |
| `public/assets/js/conversa.js` e `public/assets/css/conversa.css` | O cartão da proposta no chat. |
| `config/helpers.php` | `compra_marcador()` e `compra_ler()`, que gravam e leem o código da proposta. |

## Antes de subir para o GitHub
- **O código não tem nenhuma chave do Google.** `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` só existem no `.env`,
  que está no `.gitignore` e por isso não é enviado.
- O `.env.example` vai para o GitHub com os campos vazios, para quem baixar o projeto saber o que preencher.
- Antes do primeiro `git push`, rode `git status` e confira que o `.env` **não** aparece na lista.
- Se uma chave secreta for enviada para o GitHub por engano, apagar o arquivo não resolve, porque ela continua no histórico.
  Apague essa chave no Google Cloud (Credenciais → o seu cliente) e crie uma nova.
- A pasta `uploads/` também fica de fora: só o `.htaccess` dela é enviado.
- As senhas da tabela [Acessos](#acessos) são de demonstração e não impedem o envio para o GitHub.
  Se o site for publicado na internet, troque a senha do administrador e apague o cliente de demonstração.

## Créditos e licenças
- **Fotos dos veículos:** Wikimedia Commons, licenças livres (CC BY, CC BY-SA ou CC0). Autor e licença de cada foto
  ficam na tabela `carro_fotos` e aparecem embaixo da galeria, com link para a página original.
- **Vídeo da página inicial:** “Different Kinds Of Vintage Cars In A Show”, de Hirsh Philippe, Pexels (licença Pexels).
- **Fonte:** Archivo (SIL Open Font License), em `public/assets/fonts/`.
- **Gráficos:** Chart.js 4 (MIT).

## Arquivos removidos do site antigo
Páginas alternativas de teste (`home_lambo`, `home_amperos`), estilos e scripts sem uso (glyph-portal, story-scroll,
landing-*), a função de cartões salvos (fora do escopo de uma loja de carros que negocia pelo chat), os SQL de migração antigos (tudo está agora
em `oldcar_db.sql`), as ilustrações SVG dos carros antigos, fotos órfãs da pasta `uploads/` e fontes que não são mais usadas.
