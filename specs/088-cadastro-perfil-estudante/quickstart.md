# Quickstart: cadastro e perfil do estudante (088)

## Preparação

Base `http://localhost:8082`. Ter:

- um visitante anônimo;
- um estudante com os seis campos retirados já preenchidos;
- um estudante sem RG, sem nome do curso ou sem número de matrícula;
- um moderador.

Anotar o ano civil corrente. Capturar `/cadastro/candidato` e `/painel/estudante/perfil` em 360px e 1280px **antes** da mudança, se ainda não estiver aplicado.

```powershell
docker compose exec -T drupal vendor/bin/drush updb -y
docker compose exec -T drupal vendor/bin/drush cr
docker compose exec -T drupal vendor/bin/drush php:script modules/custom/custom_configs/scripts/verify_088_cadastro_perfil_estudante.php
```

Esperado: `11142` aplicado (ou já aplicado) e o script com `OK`. Ver [implantacao.md](contracts/implantacao.md).

## A. Campos retirados (SC-001)

1. Abrir `/cadastro/candidato` em desktop e celular: os seis campos de [ui.md](contracts/ui.md) não aparecem; nome, documentos restantes, endereço, formação e termos continuam.
2. Entrar como estudante e repetir em `/painel/estudante/perfil`.
3. No estudante que já tinha valor em algum dos seis campos, salvar o perfil sem mexer no restante e abrir a ficha do moderador: o valor antigo continua.

## B. Lista de anos (SC-002)

1. Nos dois formulários, abrir o select de ano: o primeiro é o ano corrente; não há ano anterior; o último é corrente + 15.
2. Conferir de novo depois de recarregar.
3. Deixar previsão em branco e enviar/salvar: aceito.

## C. Cadastro mínimo (SC-003, SC-008)

1. Só Nome de usuário, E-mail e termos aparecem como obrigatórios.
2. Enviar só esses três, com usuário e e-mail novos: conta criada.
3. Enviar sem um dos três: recusado, campo indicado.
4. Preencher CPF incompleto: recusado. CPF vazio: aceito.
5. CAPTCHA, se ativo no ambiente, continua exigido.
6. Cronômetro informal: o fluxo mínimo cabe em menos de 2 minutos.

## D. Edição mínima (SC-004)

1. Só o E-mail aparece obrigatório; termos não aparecem.
2. Esvaziar os opcionais, manter e-mail válido, salvar: ok.
3. Esvaziar o e-mail: recusado.
4. Informar só o mês da previsão: recusado.

## E. Navegação com cadastro parcial (SC-005)

Com a conta sem RG, curso ou matrícula:

1. Login: não fica presa no perfil por esses vazios; destination interno, se houver, é respeitado.
2. Abrir `/`, `/vagas` e outra rota do painel.
3. No perfil, não aparece o alerta de adaptação; sair do perfil funciona.
4. Conta já completa continua navegando como hoje.

## F. Moderador e preservação (SC-006, SC-007)

1. Ficha de estudante com algum dos seis campos preenchido: valor visível.
2. Ficha sem esses valores: “Não informado”.
3. Comparar no banco local, antes/depois, que nenhum valor histórico desses campos foi apagado pelo deploy nem pelo save do perfil.

## G. Regressão

- `/cadastro/empresa` inalterado.
- Login de empresa e de moderador inalterados.
- Unicidade de usuário/e-mail inalterada.

## Produção

O operador executa a esteira e o script de [implantacao.md](contracts/implantacao.md). Sem ajuste manual no admin.
