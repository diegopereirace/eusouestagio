# Contrato de interface: cadastro e edição de perfil do estudante

Rotas: `/cadastro/candidato` (anônimo) e `/painel/estudante/perfil` (role `candidato`). Sem redesenho: some só o que a spec retira; marcas de obrigatório acompanham a nova regra.

## Campos ausentes nos dois formulários

Não renderizar label, input nem coluna de:

- Sexo
- Identidade de gênero
- Estado civil
- Quantidade de filhos
- Nacionalidade
- Estado natal

Os demais campos atuais continuam visíveis, na mesma ordem relativa.

## Obrigatoriedade visível

| Tela | Únicos obrigatórios |
|------|---------------------|
| Cadastro | Nome de usuário, E-mail, aceite dos termos. Senha e confirmação só se o cadastro pedir senha na própria tela |
| Edição | E-mail |

A Previsão de formatura deixa de exibir o asterisco. Termos não aparecem na edição.

## Previsão de formatura

- Dois selects: mês e ano.
- Ano: opções do ano corrente até ano corrente + 15; nenhum ano anterior.
- Placeholder atual de mês/ano permanece.
- Recarregar a página depois da virada de ano mostra a lista nova.

## Mensagens

- Falta de usuário, e-mail ou termos no cadastro: envio recusado e campo indicado.
- E-mail vazio na edição: salvamento recusado.
- Campo opcional vazio: sem erro.
- Campo opcional preenchido fora do formato vigente daquele form: envio recusado.
- Só mês ou só ano da previsão: envio recusado.
- Conta parcial no perfil: **não** exibir o alerta que pede RG, nome do curso ou número de matrícula para continuar.

## Consulta (sem mudança pedida)

- `/painel/moderador/estudantes/{user}`: os seis campos continuam, com “Não informado” se vazio.
- Visualização do próprio perfil: valores já gravados desses campos podem continuar aparecendo.

## Viewports

Desktop (~1280px) e celular (~360px): formulário utilizável; campos retirados ausentes nos dois.
