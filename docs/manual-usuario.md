# SIGIS — Manual do Usuário

Passo a passo de cada tela do sistema, pelo olhar do perfil **Administrador** (que vê todas as telas). Onde uma tela é restrita a um perfil, isso está indicado explicitamente — ver a matriz completa em [`documentacao-tecnica.md`](documentacao-tecnica.md#perfis-e-permissões).

**Perfis existentes**: Administrador, Gestor e Colaborador. Hoje (2026-11-30) só existe um usuário Administrador em uso; quando contas de Gestor/Colaborador forem criadas, a experiência é a mesma descrita aqui, só que com os itens de menu restritos escondidos.

## Primeiro acesso

1. Acesse a URL do sistema — aparece a tela de **login** (e-mail e senha).
2. Se for a primeira vez que alguém acessa o sistema, um Administrador já deve ter sido criado por `scripts/criar_admin.php` (ver `README.md`) ou pela tela Usuários; a senha informada ali é **temporária**.
3. Ao entrar com uma senha temporária, o sistema redireciona direto para **Meu Perfil** e exige a troca antes de liberar o resto da navegação (RNF — primeiro acesso seguro, tarefa 10.2).
4. Após 5 tentativas de login erradas com o mesmo e-mail ou IP em 15 minutos, novas tentativas ficam bloqueadas temporariamente (RNF002).

## Painel

### Dashboard

![Dashboard administrativo](screenshots/dashboard.jpg)

Tela inicial, liberada para qualquer perfil logado. Mostra:

- KPIs do período selecionado: instituições atendidas, projetos ativos, doações realizadas, itens produzidos, itens doados (por unidade), resíduos reaproveitados, vidas impactadas e toneladas reutilizadas (peso das entradas, com aviso se algum item não tem peso cadastrado).
- Gráfico de produção social dos últimos 6 meses.
- Distribuição das vidas impactadas por projeto (gráfico de rosca).
- Itens abaixo do estoque mínimo (se houver algum cadastrado).
- Atividade recente (últimos 6 lançamentos de qualquer tipo).

O seletor **Mês atual / Ano atual / Personalizado** no canto superior direito refiltra os KPIs e o gráfico; clique em "Filtrar" para aplicar.

### Busca global

![Busca em SIGIS](screenshots/busca.jpg)

A caixa "Buscar em SIGIS..." no topo de qualquer tela pesquisa por nome em instituições, projetos sociais, itens e número de termo de doação ao mesmo tempo — útil pra achar rápido um registro sem saber em qual cadastro ele está.

## Cadastros

### Projetos Sociais

![Projetos Sociais](screenshots/projetos.jpg)
![Modal Novo Projeto Social](screenshots/projetos_modal.jpg)

Restrito à ação `cadastros` (Administrador e Colaborador).

1. "+ Novo Projeto Social": nome, descrição e grupo de impacto associado (opcional).
2. Editar (lápis): além dos mesmos campos, permite marcar o status como **Ativo** ou **Encerrado**.
3. Excluir (lixeira): só funciona se o projeto não tiver nenhum item, entrada, produção ou doação vinculados — senão, prefira **Encerrado** em vez de excluir (RN037, nunca exclusão física de cadastro em uso).
4. Clique no nome do projeto para abrir a página de detalhe, com o resumo de tudo o que já passou por ele.
5. A caixa de busca no topo filtra por nome.

### Grupos de Impacto & Itens

![Grupos de Impacto](screenshots/grupos.jpg)
![Modal Novo item](screenshots/grupos_modal.jpg)

Restrito à ação `itens` (só Administrador).

1. Cada card é um **grupo de impacto** (ex.: Têxteis, Plásticos) com uma cor de identificação; "+ Novo Grupo" pede nome e cor.
2. Dentro de cada grupo, "+ Novo Item" pede: nome, unidade (un, kg, par...), **peso unitário** (kg por unidade, usado no indicador "toneladas reutilizadas") e **multiplicador de impacto** (quantas "vidas impactadas" cada unidade doada representa) — os dois campos centrais pros indicadores do dashboard. A regra (vidas = quantidade × multiplicador) aparece como texto de ajuda no próprio formulário (tarefa 8.3); qualquer alteração no multiplicador de um item fica registrada na Auditoria.
3. Editar um grupo permite trocar nome/cor e desativá-lo (RN037 — inativar, não excluir, se já tiver itens).
4. Editar um item segue o mesmo padrão: trocar os dados ou desativar.

### Instituições Beneficiadas

![Instituições Beneficiadas](screenshots/instituicoes.jpg)
![Modal Nova Instituição](screenshots/instituicoes_modal.jpg)

Restrito à ação `cadastros`.

1. "+ Nova Instituição": nome, razão social, CNPJ (com validação de dígito verificador), bairro, responsável, tipo e se é uma instituição de acolhimento.
2. Editar: mesmos campos, mais a opção de inativar.
3. Excluir: bloqueado se já houver doações ou evidências vinculadas (mostra uma mensagem explicando, em vez de erro de banco).
4. Clique no nome para ver a página de detalhe: histórico de doações recebidas e evidências anexadas àquela instituição.

## Operações

### Entradas de Materiais

![Entradas de Materiais](screenshots/entradas.jpg)
![Modal Registrar Entrada](screenshots/entradas_modal.jpg)

Restrito à ação `operacoes` (Administrador e Colaborador).

1. "+ Registrar Entrada": data, **origem** (cadastro próprio, ver abaixo), projeto, item e quantidade; peso é opcional (se não informado, é calculado a partir do peso unitário do item).
2. A entrada soma direto no saldo do item em Estoque — toda entrada vira uma linha em Movimentações também.
3. A listagem tem filtro por período, projeto, grupo e item, com paginação.

### Origens das Entradas

![Origens das Entradas](screenshots/origens.jpg)

Restrito à ação `cadastros`. Cadastro simples (nome + categoria, ex.: Indústria, Campanha, Doação espontânea) usado no formulário de Entrada — existe pra não deixar "de onde veio o material" como texto livre solto (RN011/RN012).

### Estoque

![Estoque de Itens](screenshots/estoque.jpg)

Consulta liberada pra qualquer perfil logado; **ajustar saldo** e **definir estoque mínimo** são restritos à ação `itens` (só Administrador).

1. A listagem mostra o saldo atual de cada item, com busca por nome.
2. "Definir mínimo": define o estoque mínimo do item — abaixo dele, o item aparece no card "Itens abaixo do estoque mínimo" do Dashboard.
3. "Ajustar": corrige o saldo manualmente (quantidade positiva ou negativa) com um motivo obrigatório — usado pra correções que não vêm de uma entrada/produção/doação normal (ex.: perda, contagem física). Fica registrado em Movimentações como tipo `ajuste`.
4. "Histórico de Movimentações" leva pra tela com todas as movimentações de estoque, de todos os tipos.

### Histórico de Movimentações

![Histórico de Movimentações](screenshots/movimentacoes.jpg)

Mesma visibilidade da tela de Estoque. Mostra, por item, toda entrada, consumo/geração de produção, doação e ajuste, com o **saldo resultante após cada uma** — é o extrato completo de qualquer item, com filtro por item, tipo, usuário, grupo e data.

### Produção Social

![Produção Social](screenshots/producao.jpg)
![Modal Registrar Produção](screenshots/producao_modal.jpg)

Restrito à ação `operacoes`.

1. "+ Registrar Produção": data, projeto, **material consumido** (item do estoque, com saldo disponível mostrado na opção) e quantidade consumida; **produto gerado** (também um item já cadastrado — decisão da Ana, tarefa 5.1: não dá pra criar produto na hora) e quantidade gerada; resíduo reaproveitado (kg, opcional).
2. Ao salvar, o item consumido sai do estoque e o item gerado entra — as duas movimentações aparecem em Movimentações.

### Direcionamento de Doações

Fluxo em 3 passos (wizard). Restrito à ação `doacoes` (só Administrador).

![Passo 1 — Instituição](screenshots/doacoes_passo1.jpg)
![Passo 2 — Itens](screenshots/doacoes_passo2.jpg)
![Passo 3 — Confirmação](screenshots/doacoes_passo3.jpg)

1. **Passo 1**: escolher a instituição beneficiada (cards com busca).
2. **Passo 2**: escolher os itens e a quantidade de cada um a doar, dentro do saldo disponível. Cada item mostra seu multiplicador; o sistema calcula as **vidas impactadas** em tempo real (quantidade × multiplicador, somado entre os itens) conforme você digita.
3. **Passo 3**: confirma a data da doação e revisa o resumo antes de gerar o termo.
4. Ao confirmar, o sistema: baixa o estoque de cada item doado, grava a doação e o vínculo projeto/vidas por item, e **gera automaticamente o Termo de Doação** numerado `NNN/AAAA` (a numeração reinicia a cada virada de ano).

### Histórico de Doações

![Histórico de Doações](screenshots/doacoes_historico.jpg)

Mesma restrição (`doacoes`). Lista todas as doações já direcionadas, com filtro por período, instituição e projeto. "Cancelar" numa doação lançada por engano devolve os itens ao estoque e remove o termo associado — fica registrado como um ajuste em Movimentações.

### Trocas Solidárias (tarefa 8.2)

Restrito à ação `operacoes` (Administrador e Colaborador).

1. "+ Nova Troca": data, parceiro (texto livre, ex.: nome da empresa), o material entregue (sai do estoque) com sua quantidade, e o material recebido (entra no estoque) com a sua.
2. Ao registrar, as duas pontas movimentam o estoque na hora — a entrega não vai adiante se não houver saldo suficiente do material entregue.
3. A listagem tem filtro por período.

## Documentos

### Termo de Doação

![Termo de Doação](screenshots/termo.jpg)

Consulta liberada pra qualquer perfil logado (é gerado automaticamente ao confirmar uma doação, não tem tela de criação manual). Documento formal pronto pra impressão/PDF, com os dados da instituição, os itens doados e o total de vidas impactadas. A listagem de termos tem busca por número ou instituição.

### Evidências & Relatórios

![Evidências & Relatórios](screenshots/evidencias.jpg)
![Modal Nova Evidência](screenshots/evidencias_modal.jpg)

Consulta de evidências liberada pra qualquer perfil; **enviar** uma evidência é restrito à ação `operacoes`.

1. "+ Nova Evidência": instituição, data, arquivo (imagem ou PDF) e uma descrição opcional — pode ou não estar vinculada a uma doação específica.
2. A seção "Relatórios gerenciais" lista 6 relatórios prontos (projetos, instituições, entradas, produção, doações, vidas impactadas): "Visualizar" abre a tabela na tela (como no exemplo abaixo), "Exportar" baixa em CSV. Os dois respeitam o filtro de período ao lado.

![Relatório gerencial — Projetos Sociais](screenshots/relatorio_projetos.jpg)

## Administração

Telas restritas à ação `admin` — só Administrador.

### Usuários

![Usuários](screenshots/usuarios.jpg)

1. "+ Novo Usuário": nome, e-mail e perfil (Administrador/Gestor/Colaborador). O sistema gera uma **senha temporária automática** e mostra na tela de confirmação — repasse com segurança pra pessoa, ela troca no primeiro acesso.
2. Editar (lápis): nome, e-mail e perfil.
3. Redefinir senha (chave): gera uma nova senha temporária pra esse usuário, exigindo troca no próximo acesso — use se a pessoa esqueceu a senha.
4. Ativar/Desativar (pessoa): desativa o acesso sem excluir o usuário nem o histórico de registros que ele criou.

### Auditoria

![Auditoria](screenshots/auditoria.jpg)

Log de toda ação de criar/editar/excluir/alterar senha no sistema, com data, usuário, entidade afetada e o que mudou (quando aplicável). Filtra por usuário, entidade, ação e período — é o rastro de "quem fez o quê" (RF020).

### Configurações (tarefa 8.1)

Dados do cabeçalho do Termo de Doação (regional, cidade de emissão, nome e cargo do(a) signatário(a)) e o número inicial do termo — antes fixos no código, agora editáveis sem precisar mexer em arquivo. O número inicial só tem efeito no primeiro termo emitido de um ano; havendo algum termo já emitido naquele ano, a numeração simplesmente continua a partir do último. Toda alteração fica registrada na Auditoria.

## Meu Perfil

![Meu Perfil](screenshots/perfil.jpg)

Liberado pra qualquer usuário logado, sobre a própria conta:

- **Dados pessoais**: trocar o próprio nome (e-mail e perfil só um Administrador muda, pela tela Usuários).
- **Alterar senha**: pede a senha atual, a nova senha e a confirmação. É a mesma tela que aparece obrigatoriamente no primeiro acesso com senha temporária.
