# Research: Acesso identificado pelo e-mail

## R1 — Autenticação

- **Decision**: `drupal/mail_login` >= 4.2.2, com login por e-mail ou nome de usuário, busca de e-mail sem distinguir maiúsculas, e prioridade ao `mail` quando o valor digitado for e-mail.
- **Rationale**: contrib first; 4.2.0 corrige SA-CONTRIB-2025-088. Contas antigas continuam entrando pelo username.
- **Alternatives**: login só por e-mail — recusado na correção de produto. Reimplementar `user.auth` no custom — recusado pelo PRD §4.4.
- **Gap**: se o valor parece e-mail e nenhum `mail` coincide, o módulo 4.2.2 não tenta o `name`. Complemento mínimo no custom para autenticar pelo username nesse caso.

## R2 — Nome interno

- **Decision**: helper gera `name` único, até 60 caracteres, a partir da parte local do e-mail, com sufixo numérico se houver colisão. Contas existentes mantêm o `name` atual.
- **Rationale**: e-mail pode passar de 60 caracteres; Drupal exige `name` único.

## R3 — Cadastro administrativo e `/user/register`

- **Decision**: anônimo em `/user/register` vai para `/cadastro/candidato`. No formulário nativo de conta, se `name` vier vazio, o helper gera o nome interno a partir do e-mail.

## R4 — Fallback visível

- **Decision**: nome completo ou nome fantasia; se vazios, e-mail.

## R5 — Deploy

- **Decision**: hook 11143 instala o módulo, grava `mail_login.settings`, atualiza `user.mail` e remove `change own username` do moderador. `drush cex` na origem.
