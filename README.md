# Manager System

Sistema usado pelos tenants, apenas por usuários `admin` e `user`. Cada tenant tem seu próprio banco de dados (`manager_NNNN`).

Padrões de código: [`manager_assets/CODING_PATTERNS.md`](../manager_assets/CODING_PATTERNS.md).

## Chat de suporte e interno

As abas Suporte e Interno usam o mesmo layout: a conversa à esquerda e a lista
de pessoas à direita, colorida pela presença. O topo da janela mostra a conversa
atual da aba aberta (nome, presença e situação). Abaixo de 768px a lista ocupa a
aba e tocar em alguém abre a conversa, com um botão para voltar no topo.

- Interno: a lista Equipe mostra todos os usuários do tenant, com o total de
  mensagens não lidas. Clicar abre a conversa com a pessoa (ou cria uma, se
  ainda não existir). Conversas internas não são encerradas: o histórico fica
  sempre disponível.
- Suporte: a lista Atendimentos mostra os atendimentos do último mês em ordem de
  data, inclusive os finalizados. O atendimento em andamento usa a cor da
  presença do atendente `root` (`user_presences` em `manager_main`); os
  finalizados ficam em cinza neutro. Clicar no atendimento em andamento abre a
  conversa; clicar num finalizado mostra as mensagens com o campo de texto e o
  botão Enviar desabilitados, sem reabrir o atendimento. Para escrever de novo,
  use o "+" da lista (aparece quando não há atendimento aberto) ou a linha em
  andamento; a próxima mensagem cria um atendimento novo,
  e o servidor escolhe o atendente. Só usuários `root` encerram atendimentos (o
  servidor recusa `close_chat` de outros papéis). Atendimentos encerrados há mais
  de um mês saem da lista e da contagem de não lidas, mas continuam gravados no
  banco. `support_chat/bootstrap` ainda devolve os roots online em `attendants`,
  usado no topo quando não há atendimento aberto.

O botão Chat mostra um badge vermelho com o total de mensagens não lidas do suporte
e das conversas internas no tenant atual. Cada aba mostra sua própria contagem.
Carregar conversas em segundo plano não marca mensagens como lidas: a confirmação
ocorre quando a conversa está aberta e a página está visível. Mensagens de suporte
continuam na contagem quando o atendimento é encerrado, até abri-lo na lista (no máximo por um mês).

Os endpoints POST `internal_chat/seen` e `support_chat/seen` recebem `chat_id` e
`last_message_id`, validam o usuário e o tenant e avançam a leitura até a data da
mensagem exibida. Os campos de leitura existentes têm precisão de segundos.
As consultas retornam as 200 mensagens mais recentes em ordem cronológica.
Para verificar os totais e as confirmações sem usar o banco da aplicação:

```sh
php tests/chat_unread_test.php
```

## Presença no login e logoff

O login só cria a sessão autenticada depois de gravar `online` em `user_presences`.
Quando o limite `max_online_users` do tenant é atingido, o login é recusado e a
tela informa que é necessário aguardar outro usuário sair. Uma falha ao gravar a
presença também impede o login, com uma mensagem genérica para tentar novamente.

Quem ainda precisa escolher um tenant entra como `online` com `tenant_id` nulo.
A seleção e a troca de tenant verificam o limite antes de mudar o contexto;
quando não há vaga, preservam a presença e o tenant anteriores. O limite mantém
o critério existente de contar apenas usuários com status `online`.

O logoff grava `offline` e limpa o `tenant_id` da presença antes de destruir a
sessão. Para verificar esses fluxos sem acessar o banco da aplicação, execute:

```sh
php tests/user_presence_authentication_test.php
```
