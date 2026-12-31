# Quickstart: campos obrigatórios do cadastro de candidato (089)

## Preparação

Base `http://localhost:8082`. Ter:

- um visitante anônimo;
- um estudante já cadastrado, mesmo com algum dos novos obrigatórios vazio;
- e-mails e nomes de usuário ainda não usados para os envios válidos.

Confirmar `user.settings.verify_mail` ligado. Capturar `/cadastro/candidato` em 360px e 1280px **antes** da mudança, se ainda não estiver aplicado.

```powershell
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_089_fix_cadastro_obrigatorios.php
```

Esperado: script com `OK`. Ver [implantacao.md](contracts/implantacao.md) e [validacao.md](contracts/validacao.md).

## A. Marcas na tela (SC-001, SC-002, SC-003)

1. Abrir `/cadastro/candidato` em desktop e celular.
2. Conferir obrigatórios e opcionais de [ui.md](contracts/ui.md).
3. Confirmar o aviso de senha posterior e a ausência dos campos de senha.
4. Conferir que o contato aparece como WhatsApp.

## B. Cadastro com a lista corrigida (SC-004, SC-006, SC-007, SC-008)

1. Preencher só os obrigatórios de [ui.md](contracts/ui.md), usuário, e-mail e termos. Deixar opcionais vazios, inclusive período matriculado e endereço da instituição.
2. Enviar: conta criada.
3. Consultar o e-mail informado: chega a instrução para definir a senha.
4. Cronômetro informal: o fluxo cabe em menos de 3 minutos.

## C. Recusa por obrigatório faltante (SC-005)

1. Repetir o envio omitindo, um de cada vez, cada obrigatório da tela e cada campo de apoio (usuário, e-mail, termos).
2. Esperado: conta não criada; campo faltante indicado.
3. WhatsApp pela metade: recusado.
4. Cidade sem bairro: recusado.
5. Usuário ou e-mail já usados: recusado, como hoje.
6. CAPTCHA, se ativo no ambiente, continua exigido.

## D. Instituição, curso e experiência (SC-006, SC-011)

1. Instituição só com o nome: aceito.
2. Instituição extra em branco: ignorada.
3. Instituição extra só com o nome: aceito.
4. Curso ou experiência em branco: aceito.
5. Curso iniciado e incompleto: recusado.
6. Experiência sem término, com os demais dados: aceito.

## E. Contas antigas e regressão (SC-009, SC-010)

1. Entrar com estudante antigo que ainda tenha algum novo obrigatório vazio: navega no site.
2. Abrir `/painel/estudante/perfil`: só o e-mail aparece obrigatório; salvar sem completar a lista nova.
3. Comparar no banco local, antes/depois do deploy, que valores já gravados não foram apagados.
4. `/cadastro/empresa` inalterado.
5. Rodar também `verify_088_cadastro_perfil_estudante.php`: edição e campos retirados continuam no contrato 088.

## Produção

A publicação em produção é do operador. Não há passo no admin: `config_ignore=*` torna o `cim` no-op e o comportamento novo entra pelo código PHP/JS e pelo `drush cr` da esteira.

O operador executa, em `/var/www/html`:

```bash
bash scripts/deploy-prod.sh
php vendor/bin/drush.php php:script modules/custom/custom_configs/scripts/verify_089_fix_cadastro_obrigatorios.php
```

Ver [implantacao.md](contracts/implantacao.md). Sem `hook_update_N` novo (`11142` permanece o último). Sem `drush cex`.

## Resultados da validação local (2026-12-31)

Ambiente: `http://localhost:8082`, `verify_mail` ligado, CAPTCHA desligado localmente (`disable_captcha`). Scripts `verify_089` e `verify_088`: `OK.`

| Roteiro | Resultado |
|---------|-----------|
| A | Em 1280px e 360px, o cadastro marca usuário, e-mail, nome, nascimento, bairro, cidade, WhatsApp, nome da primeira instituição, escolaridade, curso, horário e duração. Opcionais visíveis sem marca. Contato rotulado WhatsApp. Sem campos de senha; aviso de definição posterior. Instituição extra `inst_nome_1` sem marca de obrigatório. |
| B | `cadastro089ok` (uid 53) criado só com os obrigatórios; período e endereço da instituição vazios. Mensagem de sucesso: e-mail com instruções para acessar a conta. Notificação de novo candidato registrada para o uid 53. Fluxo mínimo abaixo de 3 minutos. CPF incompleto recusado na validação PHP. |
| C | Envio vazio no navegador indica os obrigatórios, termos e WhatsApp com 11 dígitos. WhatsApp pela metade, cidade sem bairro e usuário já usado recusados. Omissão de cada obrigatório recusada na validação PHP. CAPTCHA permanece no ponto do cadastro; no ambiente local está desligado. |
| D | Instituição só com o nome aceita. Extra vazia ignorada e extra só com o nome aceita na validação PHP. Curso em branco aceito; curso iniciado incompleto recusado. `cadastro089b` (uid 54) criado com experiência completa e término vazio. |
| E | `ese088_parcial` (uid 50) entrou e navegou com telefone e bairro vazios. `/painel/estudante/perfil` exige só o e-mail, rótulo Telefone, e salvou sem completar a lista nova. Valores antigos não foram apagados. `/cadastro/empresa` inalterado. |

Contas de teste locais: `cadastro089ok`, `cadastro089b`. `cadastro089c` não foi usada.
