# Contrato de interface: cadastro público do candidato

Rota: `/cadastro/candidato` (anônimo). Sem redesenho: mudam as marcas de obrigatório e o rótulo de WhatsApp. A edição `/painel/estudante/perfil` fica fora deste contrato.

## Obrigatórios visíveis

Aparecem como obrigatórios:

- Nome de usuário
- E-mail
- Nome completo
- WhatsApp (o campo hoje chamado Telefone)
- Data de nascimento
- Cidade e bairro do endereço do estudante
- Escolaridade
- Nome da primeira instituição
- Nome do curso
- Duração do curso (semestres)
- Horário do curso

Nome de usuário e e-mail já são obrigatórios hoje. O aceite dos termos continua exigido no envio.

## Senha

Com a verificação de e-mail ligada (produção e local):

- Não há campo de senha nem de confirmação.
- Permanece o aviso de que a senha será definida depois, pelo e-mail.

## Opcionais visíveis

Continuam visíveis e sem marca de obrigatório: CPF, RG, órgão emissor, filiação, CEP, endereço, número, complemento e estado do estudante, redes sociais, período matriculado, tipo de curso, previsão de formatura, disponibilidade, matrícula, endereço da instituição (endereço, número, CEP, bairro, cidade, estado), instituições extras, cursos extracurriculares, experiências e deficiência.

A seção de cursos extracurriculares e a de experiências continuam com o selo “Opcional”.

## Instituição

- Só o nome da instituição aparece como obrigatório na primeira linha.
- Os demais campos da instituição aparecem como opcionais.

## Viewports

Desktop (~1280px) e celular (~360px): a mesma lista de obrigatórios; o formulário permanece utilizável.

## Fora deste contrato

Edição de perfil do estudante. Cadastro e perfil de empresa. Consulta do perfil e ficha do moderador.
