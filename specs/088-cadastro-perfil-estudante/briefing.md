# Briefing técnico: Cadastro e perfil do estudante

Insumo para o `/speckit-plan`. Os requisitos valem conforme `spec.md`.

## Pedido original

Ajustar `/cadastro/candidato` e a edição de perfil do estudante. Prints do cliente mostram o formulário atual no mobile: Dados pessoais com Sexo, Identidade de gênero, Estado civil, Quantidade de filhos, Nacionalidade e Estado natal; lista de anos da Previsão de formatura começando em 2025.

## Estado atual (2026-12-31)

- Cadastro: `modules/custom/custom_configs/modules/custom_configs_users/src/Form/CandidatoRegistrationForm.php`.
- Edição: `modules/custom/custom_panel/src/Form/CandidatoEditForm.php`, rota `/painel/estudante/perfil`.
- Campos a ocultar nos dois forms: `field_sexo`, `field_identidade_genero`, `field_estado_civil`, `field_quantidade_filhos`, `field_nacionalidade`, `field_estado_natal`.
- `getYearOptions()` nos dois forms: `for ($year = $current_year - 1; $year <= $current_year + 15; $year++)`. Em 2026 a lista começa em 2025, o que bate com o print.
- `user.settings.verify_mail: true`: o cadastro não pede senha na tela; envia e-mail para definir senha.
- Termos: `field_termo` validado no submit, sem `#required` no checkbox.
- Cadastro ainda exige, entre outros: nome completo, CPF, RG, órgão emissor, data de nascimento, sexo, endereço, telefone, instituição (primeira linha), escolaridade, período, curso, tipo, horário, previsão de formatura, disponibilidade e matrícula.
- Edição ainda exige: e-mail, nome completo, CPF, RG, data de nascimento, sexo, nome do curso, mês/ano da previsão e número de matrícula.
- Bloqueio: `EstudanteCadastroObrigatorio` (`field_nome_curso`, `field_rg`, `field_numero_matricula`) + `EstudanteCadastroIncompletoSubscriber` redireciona GET/POST para `/painel/estudante/perfil`. Login e definição de senha também forçam esse destino. O form de edição mostra alerta de adaptação. `CadastroAdaptacaoMailer` envia aviso único (`cadastro_adaptacao`, hook `11132`).
- Consulta: `candidato-perfil.html.twig` e `custom-panel-moderador-estudante.html.twig` ainda exibem os seis campos. A spec autoriza a ficha do moderador a continuar mostrando valores existentes. A visualização do próprio perfil não foi pedida para mudança.
- PRD §3.2 e UC-03/UC-04 documentam a obrigatoriedade atual e o redirect do cadastro incompleto.

## Validação visual obrigatória (implementação)

- Abrir `/cadastro/candidato` e `/painel/estudante/perfil` em desktop e mobile.
- Os seis campos removidos não aparecem.
- A lista de anos da Previsão de formatura começa no ano atual e não mostra anos anteriores.
- No cadastro, só Nome de usuário, E-mail e termos aparecem como obrigatórios; o envio funciona com os demais campos vazios.
- Estudante com cadastro parcial consegue sair do perfil e navegar no site.

## Pontos de atenção para o plano

- Validação PHP hoje recusa CPF/RG/previsão vazios mesmo se `#required` cair; precisa acompanhar a nova opcionalidade.
- Primeira instituição no cadastro está `#required`; a spec torna esses blocos opcionais.
- Não apagar field storage nem valores. Não reescrever dados no deploy.
- Produção prod-owned: comportamento novo sobe por código/`hook_update_N` se houver estrutura; `cim` sozinho não basta.
- Atualizar `PRD.md` nas seções de UC-03, UC-04, campos do candidato e `cadastro_adaptacao`.
- Não alterar `core/` nem `vendor/`.
