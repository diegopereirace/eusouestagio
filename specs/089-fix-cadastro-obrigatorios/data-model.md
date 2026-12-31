# Data Model: Campos obrigatórios do cadastro de candidato (089)

Nenhum field storage, field instance, tipo de parágrafo, View, permissão ou display é criado ou removido. Os valores já gravados permanecem. A obrigatoriedade nova vale no envio do cadastro público; o armazenamento continua aceitando vazio nas contas antigas.

## Conta de estudante (`user` + role `candidato`)

| Dado | Machine name | Cadastro público depois desta feature | Edição de perfil | Contas já existentes |
|------|--------------|----------------------------------------|------------------|----------------------|
| Nome de usuário | `name` | Obrigatório; mínimo 3; único | Não editável neste form | Intactas |
| E-mail | `mail` | Obrigatório; formato e unicidade atuais | Único obrigatório | Intactas |
| Senha | `pass` | Fora da tela se `verify_mail`; definição posterior por e-mail | Não | Intactas |
| Aceite dos termos | `field_termo` | Obrigatório no envio | Ausente | Intactas |
| Nome completo | `field_nome_completo` | Obrigatório | Opcional | Pode continuar vazio |
| WhatsApp | `field_telefone` | Obrigatório; 11 dígitos | Opcional | Pode continuar vazio |
| Data de nascimento | `field_data_nascimento` | Obrigatório | Opcional | Pode continuar vazio |
| Cidade | `field_cidade` | Obrigatório | Opcional | Pode continuar vazio |
| Bairro | `field_bairro` | Obrigatório | Opcional | Pode continuar vazio |
| Escolaridade | `field_escolaridade` | Obrigatório | Opcional | Pode continuar vazio |
| Nome do curso | `field_nome_curso` | Obrigatório | Opcional | Pode continuar vazio |
| Duração do curso (semestres) | `field_duracao_curso` | Obrigatório | Opcional | Pode continuar vazio |
| Horário do curso | `field_horario_curso` | Obrigatório | Opcional | Pode continuar vazio |
| Período matriculado | `field_periodo_letivo` | Opcional | Opcional | Intactas |
| Demais campos do form | CPF, RG, órgão, filiação, CEP, endereço, número, complemento, estado, redes, tipo de curso, previsão, disponibilidade, matrícula, deficiência, CID | Opcionais; formato atual se preenchido | Opcionais | Intactas |

Campos retirados na 088 (`field_sexo`, `field_identidade_genero`, `field_estado_civil`, `field_quantidade_filhos`, `field_nacionalidade`, `field_estado_natal`) continuam fora dos dois forms de preenchimento.

## Instituição de ensino (`field_instituicao_ensino` → paragraph `instituicao_ensino`)

| Campo do bloco | Cadastro | Edição |
|----------------|----------|--------|
| Nome (`inst_nome_*` / `field_nome_instituicao`) | Primeira linha obrigatória; linha extra iniciada exige nome | Sem mudança desta feature |
| Endereço, número, CEP, bairro, cidade, estado | Opcionais em qualquer linha | Sem mudança desta feature |
| Linha extra totalmente vazia | Ignorada | Sem mudança desta feature |

## Curso extracurricular e experiência

Sem mudança de modelo. No cadastro:

| Bloco | Linha vazia | Linha iniciada |
|-------|-------------|----------------|
| Curso extracurricular | Ignorada | Todos os campos da linha |
| Experiência | Ignorada | Empresa, cargo, data de início, regime e atividades; término pode ficar vazio |

## Persistência no cadastro novo

O submit continua gravando campo simples só quando houver valor. Depois desta feature, um cadastro aceito terá os obrigatórios preenchidos. Campo opcional vazio não é gravado.

## Validação versus armazenamento

| Camada | Obrigatório depois da 089 |
|--------|---------------------------|
| Form API do cadastro | Lista da tela + usuário + e-mail |
| Field instance (`required`) | Sem mudança; o save programático do form não chama `$entity->validate()` |
| Navegação autenticada | Sem bloqueio por campo vazio (088) |

## Fora deste modelo

Cadastro e perfil de empresa. Admin `/user/{uid}/edit`. Regras de candidatura. Exclusão histórica.
