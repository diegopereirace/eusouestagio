# Briefing técnico: Campos obrigatórios do cadastro de candidato

Insumo para o `/speckit-plan`. Os requisitos valem conforme `spec.md`.

## Pedido original

Corrigir os campos obrigatórios de `/cadastro/candidato` para: Nome, e-mail, WhatsApp, senha, data de nascimento, cidade e bairro, escolaridade, instituição (só o nome), curso, semestre e turno.

Pedido conferido também em produção: `https://eusouestagio.com.br/cadastro/candidato`.

## Decisões de 2026-12-31

- Q1: B — a senha continua sendo definida depois, pelo e-mail. O formulário não volta a pedir senha nem confirmação.
- Q2: B — semestre é a duração do curso em semestres (`field_duracao_curso`). O período matriculado (`field_periodo_letivo`) permanece opcional.

## Estado atual (2026-12-31)

- Cadastro: `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`.
- Produção e local (`user.settings.verify_mail: true`): o formulário **não** pede senha. Mostra o aviso para definir a senha depois, por e-mail. Esta feature mantém esse fluxo.
- Produção marca como obrigatórios só **Nome de usuário** e **E-mail**. O aceite dos termos é validado no envio, sem marca visual de obrigatório no checkbox.
- Feature 088 já publicada: demais campos do cadastro aceitam vazio. Conta parcial não prende o estudante no perfil.
- Edição de perfil: `CandidatoEditForm` em `/painel/estudante/perfil`; só e-mail com `#required`. Fora do pedido, que cita só `/cadastro/candidato`.

## Correspondência pedido × tela

| Pedido | Campo na tela | Machine name |
|--------|----------------|--------------|
| Nome | Nome completo | `field_nome_completo` |
| e-mail | E-mail | `mail` |
| WhatsApp | Telefone | `field_telefone` |
| senha | Fora da tela; definição posterior por e-mail | fluxo `verify_mail` |
| data de nascimento | Data de nascimento | `field_data_nascimento` |
| cidade e bairro | Cidade e Bairro do endereço do estudante | `field_cidade`, `field_bairro` |
| escolaridade | Escolaridade | `field_escolaridade` |
| instituição (só o nome) | Instituição de Ensino | `inst_nome_0` |
| curso | Nome do curso | `field_nome_curso` |
| semestre | Duração do curso (semestres) | `field_duracao_curso` |
| turno | Horário do curso | `field_horario_curso` |

Campos de apoio que a spec mantém obrigatórios por premissa: `name` (Nome de usuário) e `field_termo`.

## Instituição

`CandidatoLinhaParagraph::INSTITUICAO` hoje exige a linha completa quando qualquer campo da instituição é preenchido. A spec pede só o nome. Linha extra vazia continua ignorada.

## Validação visual obrigatória (implementação)

- Abrir `/cadastro/candidato` em desktop e mobile, como visitante.
- Conferir marcas de obrigatório da lista corrigida.
- Confirmar que senha e confirmação continuam fora da tela, com o aviso de definição posterior.
- Enviar com os obrigatórios e os opcionais vazios.
- Recusar o envio ao omitir cada obrigatório da tela.
- Instituição só com o nome deve passar.
- Semestre obrigatório = duração do curso; período matriculado pode ficar vazio.
- Não alterar `/painel/estudante/perfil` nesta feature.

## Pontos de atenção para o plano

- Validação PHP e JS de máscara de telefone precisam acompanhar WhatsApp obrigatório.
- `field_duracao_curso` passa a ser obrigatório; `field_periodo_letivo` segue opcional.
- Produção prod-owned: comportamento novo sobe por código; `cim` sozinho não basta.
- Atualizar `PRD.md` na obrigatoriedade do cadastro público (§3.2 e nota de `/cadastro/candidato`).
- Não alterar `core/` nem `vendor/`.
