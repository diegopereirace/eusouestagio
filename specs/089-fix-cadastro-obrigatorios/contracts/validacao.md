# Contrato de validação: cadastro público do candidato

Vale no envio de `/cadastro/candidato`. Servidor e navegador recusam o mesmo conjunto. A edição de perfil não muda.

## Recusa por vazio

O envio é recusado e o campo faltante é indicado quando estiver vazio ou só com espaços:

- Nome de usuário
- E-mail
- Nome completo
- WhatsApp
- Data de nascimento
- Cidade
- Bairro
- Escolaridade
- Nome da primeira instituição
- Nome do curso
- Duração do curso (semestres)
- Horário do curso
- Aceite dos termos (não marcado)

Cidade preenchida e bairro vazio, ou o contrário: recusa o faltante.

## Recusa por formato (campo preenchido)

| Campo | Regra vigente depois desta feature |
|-------|-------------------------------------|
| Nome de usuário | Mínimo 3 caracteres; único |
| E-mail | Formato válido; único |
| WhatsApp | 11 dígitos, no formato da máscara `(00) 00000-0000` |
| CPF | Vazio aceito; preenchido com 11 dígitos |
| RG | Vazio aceito; preenchido com 6 a 12 dígitos |
| Previsão de formatura | Os dois vazios aceitos; só mês ou só ano recusado |
| Data de nascimento | Regras atuais do widget de data |
| Duração do curso | Texto não vazio; sem regra numérica nova |
| Senha | Só se o campo existir na tela (`verify_mail` desligado) |

## Instituição

| Situação | Resultado |
|----------|-----------|
| Primeira linha sem nome | Recusado |
| Primeira linha só com o nome | Aceito |
| Primeira linha com nome e endereço parcial | Aceito |
| Linha extra totalmente vazia | Ignorada |
| Linha extra iniciada sem nome | Recusado |
| Linha extra só com o nome | Aceito |

## Curso extracurricular e experiência

| Situação | Resultado |
|----------|-----------|
| Linha totalmente vazia | Ignorada; cadastro pode seguir |
| Curso iniciado e incompleto | Recusado |
| Experiência iniciada sem empresa, cargo, início, regime ou atividades | Recusado |
| Experiência com esses cinco dados e término vazio | Aceito |

## Permanecem

- Unicidade de usuário e e-mail, conferida também em `POST /api/cadastro/candidato/disponibilidade`.
- Verificação antiabuso do ponto `custom_configs_users_candidato_registration_form`, quando ativa.
- Campo opcional preenchido fora do formato: envio recusado.
- Campo opcional vazio: sem erro.

## Contas já existentes

Nenhuma conta antiga é revalidada por esta lista. Login e navegação continuam como na feature 088.
