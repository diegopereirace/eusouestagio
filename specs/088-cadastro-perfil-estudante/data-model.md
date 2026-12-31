# Data Model: Cadastro e perfil do estudante (088)

Nenhum field storage, field instance, tipo de parágrafo, View, permissão ou display é criado ou removido. Os valores já gravados permanecem.

## Conta de estudante (`user` + role `candidato`)

| Dado | Cadastro público | Edição de perfil | Obrigatório depois desta feature |
|------|------------------|------------------|----------------------------------|
| Nome de usuário (`name`) | Sim | Não editável neste form | Sim, só no cadastro; mínimo atual de 3 caracteres |
| E-mail (`mail`) | Sim | Sim | Sim nos dois; formato e unicidade atuais |
| Senha | Só se `verify_mail` estiver desligado | Não | Sim só nesse caso, com confirmação |
| Aceite dos termos (`field_termo`) | Sim | Não | Sim só no cadastro |
| Demais campos que permanecem no form | Sim | Sim | Não; formato atual vale se preenchido |

Campos que continuam no preenchimento (lista atual menos os retirados): nome completo, CPF, RG, órgão emissor, data de nascimento, filiação, endereço, telefone, redes, instituição, escolaridade, período, curso, tipo, horário, duração, previsão de formatura, disponibilidade, matrícula, deficiência, CID, cursos extracurriculares e experiências.

## Campos retirados do preenchimento

Permanecem no armazenamento e na consulta.

| Machine name | Cadastro | Edição | Ficha do moderador | Consulta do próprio perfil |
|--------------|----------|--------|--------------------|----------------------------|
| `field_sexo` | Ausente | Ausente; save não grava | Continua | Continua se houver valor |
| `field_identidade_genero` | Ausente | Ausente; save não grava | Continua | Continua se houver valor |
| `field_estado_civil` | Ausente | Ausente; save não grava | Continua | Continua se houver valor |
| `field_quantidade_filhos` | Ausente | Ausente; save não grava | Continua | Continua se houver valor |
| `field_nacionalidade` | Ausente | Ausente; save não grava | Continua | Continua se houver valor |
| `field_estado_natal` | Ausente | Ausente; save não grava | Continua | Continua se houver valor |

Save da edição **não** pode chamar `set()` nesses seis campos. Save do cadastro **não** recebe mais esses inputs.

## Previsão de formatura (`field_previsao_formatura`)

Armazenamento atual: data lógica `YYYY-MM-01`.

| Regra | Valor |
|-------|--------|
| Primeiro ano oferecido | Ano civil corrente no fuso do site |
| Último ano oferecido | Ano corrente + 15 |
| Anos anteriores | Não entram na lista |
| Mês e ano | Os dois preenchidos ou os dois vazios |
| Vazio | Aceito; não grava data nova |
| Ano gravado &lt; ano corrente | Permanece no banco; consulta mostra; save com selects vazios não apaga |

## Cadastro parcial

Conta `candidato` utilizável com qualquer subconjunto dos dados de perfil vazio, inclusive `field_rg`, `field_nome_curso` e `field_numero_matricula`.

| Estado anterior | Estado novo |
|-----------------|-------------|
| GET/POST fora da allowlist → redirect ao perfil | Sem redirect por esses vazios |
| Login / definir senha → perfil se incompleto | Destino normal (077/083) |
| Alerta no form de edição | Ausente |
| Fila/e-mail `cadastro_adaptacao` | Sem novos envios |

`field_rg` permanece `required: true` na config da field instance; isso não volta a travar os dois forms customizados nem a navegação.

## Fila de aviso (State)

| Chave | Depois do `11142` |
|-------|-------------------|
| `custom_configs_users.cadastro_adaptacao_pendente` | Ausente |
| `user.data` `cadastro_adaptacao_aviso` | Intacta |

## Fora deste modelo

Cadastro e perfil de empresa. Exclusão histórica. Regras de candidatura.
