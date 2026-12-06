# Feature Specification: Gestão de Consentimento de Cookies em Conformidade com a LGPD

**Feature Directory**: `specs/074-lgpd-consentimento-cookies`  
**Feature Branch**: `074-lgpd-consentimento-cookies`  
**Created**: 2026-12-06  
**Status**: Draft  
**Predecessors**: `008-rodape-redesign`, `059-cadastro-candidato-legal`, `060-build-assets-webperf`, `063-recaptcha-formularios-anonimos`, `070-script-deploy-producao`, `071-config-prod-owned`  
**Input**: User description: "Substituir o aviso de cookies atual (que hoje é apenas de fachada) por um sistema real, funcional e completo de gestão de consentimento de cookies em total conformidade com a LGPD (Lei nº 13.709/2018 e diretrizes da ANPD)."

## Escopo

### Inclui

- Desativação e remoção completa do aviso de cookies de fachada atualmente embutido no tema público (marcação estática, estilos órfãos e cookie legado sem efeito real), sem deixar resíduos visuais nem conflitos de empilhamento.
- Bloqueio prévio real (*opt-in* estrito — Art. 7º e Art. 8º da LGPD) de qualquer cookie, rastreador, pixel, coleta analítica ou conteúdo incorporado não essencial antes da manifestação livre, informada e inequívoca do titular.
- Operação imediata apenas dos recursos estritamente necessários ao funcionamento e à segurança do portal (sessão autenticada, proteção contra falsificação de requisição, verificação antiabuso em formulários públicos e armazenamento da própria escolha de consentimento).
- Gestão granular por quatro categorias em português do Brasil, administráveis no painel de gestão do portal com finalidade, fornecedor e prazo de retenção declarados:
  1. **Estritamente Necessários** (sempre ativos, sem opção de desativação);
  2. **Desempenho e Analytics** (desativados por padrão — *opt-in*);
  3. **Funcionais e Preferências** (desativados por padrão — *opt-in*);
  4. **Marketing e Publicidade** (desativados por padrão — *opt-in*).
- Banner de primeiro nível com simetria visual e cognitiva entre **"Aceitar todos"**, **"Rejeitar não essenciais"** e **"Configurar preferências"** (sem padrões enganosos / *dark patterns*, conforme Guia Orientativo de Cookies da ANPD), contendo texto claro em português e links diretos para `/politica-de-privacidade` e `/termos-de-uso`.
- Modal de segundo nível acessível e responsivo com controles individuais por categoria, detalhamento de serviços/cookies e ação **"Salvar preferências"**.
- Gatilho permanente **"Preferências de Cookies"** no rodapé institucional do portal (desktop e mobile), permitindo revisar, alterar ou revogar o consentimento a qualquer momento (Art. 8º, §5º da LGPD) tanto para visitantes anônimos quanto para usuários autenticados, com limpeza imediata dos cookies não essenciais revogados ao alcance do domínio.
- Controle de versão da política de cookies (iniciando em `1.0`), forçando nova coleta de consentimento sempre que a versão vigente for incrementada pela administração.
- Registro auditável e minimizado de comprovação de consentimento (Art. 8º, §2º da LGPD), sem coleta de dados pessoais identificáveis desnecessários, gravando identificador anônimo, data/hora UTC, versão da política, categorias consentidas/rejeitadas e tipo de ação (`accept_all`, `reject_non_essential`, `custom`, `revoke`).
- Preservação integral do cache de páginas públicas para visitantes anônimos, estabilidade visual sem deslocamento de layout (`CLS = 0`), conformidade de acessibilidade WCAG 2.1 AA e convivência visual sem sobreposição com o botão flutuante de WhatsApp e o selo de verificação antiabuso nos formulários públicos.
- Provisionamento automatizado e idempotente para ambientes novos e produção, respeitando a governança de configurações editáveis em produção.

### Fora

- Contratação comercial ou criação de contas externas em ferramentas de terceiros (como contas de análise de tráfego ou mídia paga); o portal entrega a governança, as categorias e o bloqueio/desbloqueio prontos para os serviços atuais e futuros.
- Reescrita jurídica do texto integral das páginas `/politica-de-privacidade` e `/termos-de-uso` (mantém-se a referência direta às páginas legais já publicadas, sem sobrescrever edições jurídicas do cliente).
- Bloqueio da verificação de segurança antiabuso nos formulários públicos de login, recuperação de senha, cadastros e contato (classificada e declarada de forma transparente como recurso estritamente necessário à segurança contra fraude e automação).
- Coleta de nome, CPF, e-mail ou endereço IP completo no registro de auditoria de consentimento (vedado pelo princípio da minimização — Art. 6º, III da LGPD).
- Execução remota de comandos no servidor de produção pelo agente de desenvolvimento (operação exclusiva do administrador humano).

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Escolha simétrica e bloqueio prévio no primeiro acesso (Priority: P1)

Como visitante que acessa o portal pela primeira vez (ou sem decisão vigente), quero visualizar imediatamente um aviso claro e equilibrado sobre o uso de cookies — com opções equivalentes para aceitar todos, rejeitar os não essenciais ou configurar minhas preferências — sabendo que nenhum rastreador opcional funcionará antes da minha escolha.

**Why this priority**: É o núcleo legal da LGPD (Art. 7º e 8º) e das diretrizes da ANPD; elimina o risco regulatório do aviso atual de fachada e protege a privacidade por padrão desde o primeiro carregamento.

**Independent Test**: Abrir o portal em janela anônima limpa, inspecionar cookies e requisições de rede antes de qualquer clique e validar os fluxos de "Rejeitar não essenciais" e "Aceitar todos".

**Acceptance Scenarios**:

1. **Given** um visitante em janela anônima sem consentimento prévio, **When** qualquer página pública carrega, **Then** o banner de consentimento é exibido sem deslocar o conteúdo da página, apresentando os botões **"Aceitar todos"**, **"Rejeitar não essenciais"** e **"Configurar preferências"** com igual peso visual, contraste legível e link funcional para `/politica-de-privacidade` (e referência a `/termos-de-uso`), enquanto nenhum cookie ou serviço não essencial é carregado.
2. **Given** o banner aberto no primeiro acesso, **When** o visitante clica em **"Rejeitar não essenciais"**, **Then** o banner fecha imediatamente, apenas a preferência estritamente necessária com a decisão de rejeição é gravada, e ao navegar para outras páginas ou recarregar o portal os serviços não essenciais permanecem bloqueados e o banner não reaparece.
3. **Given** o banner aberto no primeiro acesso, **When** o visitante clica em **"Aceitar todos"**, **Then** o banner fecha, o consentimento para todas as categorias é persistido na versão vigente e os serviços vinculados às categorias opcionais passam a ser autorizados e executados dinamicamente sem exigir recarregamento manual da página.

---

### User Story 2 — Configuração granular por categorias (Priority: P1)

Como titular dos dados (visitante ou usuário autenticado), quero abrir o painel detalhado de preferências para entender quais categorias e serviços existem, para qual finalidade e por quanto tempo retêm dados, podendo habilitar apenas as categorias específicas que desejo autorizar.

**Why this priority**: A ANPD exige granularidade real por finalidade e transparência sobre retenção; escolhas do tipo "tudo ou nada" para finalidades distintas descaracterizam o consentimento livre e específico.

**Independent Test**: Clicar em "Configurar preferências" a partir do banner inicial, verificar estado inicial dos controles, ativar somente "Desempenho e Analytics", salvar e auditar que apenas essa categoria foi liberada.

**Acceptance Scenarios**:

1. **Given** o visitante no banner de consentimento, **When** aciona **"Configurar preferências"**, **Then** abre-se um modal acessível contendo as quatro categorias em português (**Estritamente Necessários**, **Desempenho e Analytics**, **Funcionais e Preferências** e **Marketing e Publicidade**), cada uma com descrição clara de finalidade e inventário de cookies/serviços (nome, finalidade e tempo de retenção).
2. **Given** o modal aberto antes de qualquer aceite prévio, **When** o titular inspeciona os seletores de categoria, **Then** **Estritamente Necessários** aparece ativo e bloqueado para desativação, enquanto as três categorias não essenciais aparecem desmarcadas por padrão.
3. **Given** o modal aberto, **When** o titular ativa apenas **Desempenho e Analytics**, mantém **Marketing e Publicidade** desativado e clica em **"Salvar preferências"**, **Then** somente os serviços de Desempenho e Analytics são liberados e os serviços de Marketing e Publicidade permanecem integralmente bloqueados.

---

### User Story 3 — Revogação e alteração contínua pelo rodapé (Priority: P1)

Como titular que já aceitou ou rejeitou cookies anteriormente (inclusive após fazer login como estudante ou empresa), quero encontrar facilmente a opção **"Preferências de Cookies"** no rodapé de qualquer página para revisar minhas escolhas ou revogar permissões concedidas com a mesma facilidade com que consenti.

**Why this priority**: Cumpre o Art. 8º, §5º da LGPD (direito de revogação gratuita e facilitada a qualquer momento) e corrige a falha atual que impedia usuários autenticados de gerenciarem seu consentimento.

**Independent Test**: Aceitar todos os cookies, navegar pelo site (anônimo e autenticado), acionar "Preferências de Cookies" no rodapé, desmarcar categorias opcionais, salvar e verificar remoção dos cookies não essenciais e bloqueio nas navegações seguintes.

**Acceptance Scenarios**:

1. **Given** qualquer página pública com rodapé institucional visível (em desktop ou dentro do acordeão "Institucional" no celular), **When** o visitante ou usuário autenticado clica em **"Preferências de Cookies"**, **Then** o modal de preferências abre imediatamente refletindo fielmente as categorias atualmente ativas ou inativas do titular.
2. **Given** um titular que havia aceitado categorias não essenciais, **When** reabre o modal pelo rodapé, desativa uma ou todas as categorias opcionais e salva, **Then** o estado de consentimento é atualizado imediatamente, os cookies não essenciais pertencentes ao domínio do portal são apagados e os respectivos serviços deixam de ser disparados nas próximas interações (exibindo orientação clara caso o encerramento completo de um script já ativo na aba exija atualização da página).

---

### User Story 4 — Comprovação de auditoria e versionamento da política (Priority: P2)

Como controlador de dados do portal, preciso que cada manifestação de consentimento ou revogação gere um registro auditável sem dados pessoais excessivos e esteja vinculada a uma versão da política de cookies, para comprovar conformidade perante titulares ou a ANPD e solicitar novo aceite quando houver mudança relevante nas finalidades.

**Why this priority**: O Art. 8º, §2º da LGPD atribui ao controlador o ônus da prova de que o consentimento foi obtido em conformidade com a lei; o versionamento garante que mudanças de finalidade não operem sob consentimento desatualizado.

**Independent Test**: Realizar ações de aceitar todos, rejeitar, personalizar e revogar verificando os registros gerados no armazenamento de auditoria; em seguida incrementar a versão da política na administração e validar a reexibição do banner.

**Acceptance Scenarios**:

1. **Given** que um titular executa qualquer decisão de consentimento (`accept_all`, `reject_non_essential`, `custom` ou `revoke`), **When** a preferência é confirmada, **Then** o sistema registra um comprovante contendo identificador anônimo do consentimento, data e hora em UTC, versão vigente da política, mapa de categorias aceitas/rejeitadas e tipo da ação, sem armazenar nome, e-mail, CPF ou endereço IP integral.
2. **Given** um titular que já possui consentimento válido gravado para a versão `1.0`, **When** a administração atualiza a versão da política de cookies para `1.1` (ou `2.0`), **Then** no próximo acesso do titular os serviços não essenciais voltam ao estado bloqueado preventivo e o banner reaparece solicitando nova decisão para a nova versão.

---

### User Story 5 — Gestão administrativa, acessibilidade e preservação de performance (Priority: P2)

Como administrador do portal, quero editar textos do aviso, descrições de categorias, lista de cookies e versão da política diretamente pela interface administrativa, sem prejudicar o tempo de carregamento das páginas públicas, a acessibilidade por teclado ou os elementos flutuantes e formulários de cadastro do site.

**Why this priority**: Mantém autonomia operacional pós-implantação (sem depender de desenvolvimento para atualizar textos ou declarar um novo serviço) e preserva os ganhos de performance e conversão do portal.

**Independent Test**: Editar um texto do banner no painel administrativo e validar atualização para visitantes; medir estabilidade de layout (`CLS`) e resposta em cache de páginas públicas; testar navegação completa por teclado (`Tab`, `Shift+Tab`, `Esc`) e ausência de sobreposição com WhatsApp e formulários públicos em mobile e desktop.

**Acceptance Scenarios**:

1. **Given** o administrador autenticado na área de configuração do portal, **When** altera textos do banner, descrições de categorias, itens declarados de cookies ou versão da política e salva, **Then** as alterações passam a refletir na interface de consentimento sem necessidade de alteração de código.
2. **Given** dois visitantes anônimos com escolhas de consentimento diferentes acessando `/`, `/vagas` ou `/sobre-nos`, **When** o servidor entrega o documento inicial da página, **Then** ambos recebem a resposta em cache público sem fragmentação por cookie de consentimento, enquanto a exibição do banner e a ativação condicional ocorrem no navegador.
3. **Given** um usuário navegando apenas com teclado ou leitor de tela, **When** o banner ou o modal de preferências está aberto, **Then** consegue percorrer todos os controles em ordem lógica (`Tab` / `Shift+Tab`), acionar botões e seletores com rótulos acessíveis, fechar o modal com `Esc` retornando o foco ao elemento acionador e ler textos com contraste mínimo WCAG AA.
4. **Given** páginas com botão flutuante do WhatsApp e formulários públicos com selo de verificação antiabuso (`/cadastro/candidato`, `/cadastro/empresa`, `/contato`, `/user/login`), **When** o banner de consentimento está visível em desktop ou celular, **Then** nenhum controle interativo ou selo obrigatório fica obstruído ou inacessível ao toque/clique.

---

### Edge Cases

- **Cookie legado da fachada anterior (`lgpd_consent`)**: visitantes que já possuíam o cookie `lgpd_consent` gravado pela implementação antiga não tiveram consentimento granular nem versionado; o sistema deve ignorar e remover automaticamente o cookie legado no primeiro acesso, exibindo o novo banner em conformidade com a versão `1.0`.
- **Navegador com armazenamento de cookies bloqueado ou restrito**: se o navegador impedir a gravação do cookie de consentimento, os serviços não essenciais permanecem estritamente bloqueados por segurança (falha fechada / *fail-safe* pró-privacidade), sem quebrar a navegação pública do portal.
- **Indisponibilidade momentânea na gravação do registro de comprovação**: caso o envio assíncrono do comprovante de auditoria falhe por oscilação de rede, a escolha local do titular no navegador deve ser respeitada imediatamente (especialmente rejeição/revogação) sem travar a interface, permitindo tentativa segura ou registro resiliente sem expor erro técnico ao visitante.
- **Abuso na gravação de registros de consentimento**: submissões repetitivas ou automatizadas contra o receptor de comprovantes devem ser contidas por controle de frequência e validação de origem, evitando poluição ou sobrecarga da base de auditoria.
- **Conteúdo externo incorporado (*iframes* / vídeos / mapas)**: se um conteúdo editorial incorporar mídia externa dependente de consentimento enquanto a respectiva categoria estiver negada, o espaço deve exibir um aviso contextual amigável em português com botão direto para autorizar a categoria ou abrir as preferências, sem disparar conexão prévia ao domínio terceiro.
- **Telas reduzidas (320px–390px) com teclado virtual ou zoom de 200%**: o modal de preferências deve manter rolagem interna própria e cabeçalho/rodapé de ação acessíveis, sem cortar os botões "Salvar preferências" ou "Rejeitar não essenciais".
- **Transição anônimo → autenticado**: quando um visitante aceita ou rejeita cookies em `/cadastro/candidato` ou `/user/login` e autentica na sequência, sua escolha de consentimento permanece válida e continua editável pelo link "Preferências de Cookies" no rodapé ( inclusive nas rotas públicas acessadas logado).
- **Deploy contínuo em produção**: reexecuções da esteira de atualização em produção não podem sobrescrever textos, categorias ou incrementos de versão já ajustados pela administração no ambiente produtivo.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: O portal DEVE remover integralmente o aviso de cookies de fachada anterior (marcação injetada, regras visuais órfãs e leitura do cookie legado `lgpd_consent`), limpando automaticamente o cookie legado quando encontrado no navegador do visitante.
- **FR-002**: O sistema DEVE bloquear preventivamente a execução de qualquer script, pixel, coletor analítico ou conteúdo incorporado não essencial e impedir a gravação de cookies não essenciais antes do consentimento explícito do titular (*opt-in* prévio).
- **FR-003**: Apenas cookies e recursos estritamente necessários ao funcionamento técnico e à segurança do portal (sessão autenticada, proteção contra falsificação de formulários, verificação antiabuso nas páginas públicas de formulário e o cookie técnico de preferência de consentimento) DEVEM operar sem consentimento prévio, estando todos declarados de forma transparente na categoria correspondente.
- **FR-004**: O sistema DEVE disponibilizar quatro categorias de consentimento em português do Brasil, cada uma com título, descrição de finalidade e inventário de cookies/serviços declarados (nome, fornecedor/origem, finalidade e prazo de retenção):
  - **Estritamente Necessários** (sempre habilitada e não desativável);
  - **Desempenho e Analytics** (desabilitada por padrão);
  - **Funcionais e Preferências** (desabilitada por padrão);
  - **Marketing e Publicidade** (desabilitada por padrão).
- **FR-005**: O banner de primeiro nível DEVE apresentar texto informativo objetivo em português com link direto para `/politica-de-privacidade` (e menção acessível a `/termos-de-uso`) e três ações no mesmo nível hierárquico — **"Aceitar todos"**, **"Rejeitar não essenciais"** e **"Configurar preferências"** — com dimensões, legibilidade e destaque visual equivalentes, vedado o uso de cores apagadas, links disfarçados ou obstáculos extras para rejeitar.
- **FR-006**: O modal de segundo nível (**"Configurar preferências"**) DEVE permitir alternar individualmente cada categoria opcional e confirmar a escolha por meio de **"Salvar preferências"** (além de permitir aceitar todos ou rejeitar não essenciais diretamente no modal), liberando imediatamente apenas os serviços das categorias autorizadas sem exigir recarregamento manual da página.
- **FR-007**: O sistema DEVE fornecer um padrão claro e documentado para cadastro e encapsulamento de scripts e conteúdos incorporados de terceiros vinculados a cada categoria, garantindo que qualquer novo serviço adicionado siga o bloqueio prévio até o aceite da respectiva finalidade e integre a sinalização de consentimento compatível com plataformas analíticas/publicitárias modernas.
- **FR-008**: O rodapé institucional do portal DEVE exibir de forma permanente o item **"Preferências de Cookies"** na seção Institucional (visível tanto na grade desktop quanto no acordeão mobile), capaz de reabrir o modal de preferências imediatamente para visitantes anônimos e usuários autenticados.
- **FR-009**: Ao revogar uma ou mais categorias previamente aceitas, o sistema DEVE atualizar imediatamente a preferência armazenada, bloquear execuções subsequentes dos serviços desmarcados, excluir os cookies não essenciais acessíveis no domínio/caminho do portal e informar de forma clara caso o encerramento de recursos já carregados na memória da aba dependa de atualização da página.
- **FR-010**: A solução DEVE manter um identificador de versão da política de cookies (valor inicial `1.0`), comparando-o com a versão registrada na preferência do titular e reexibindo automaticamente o banner (com bloqueio preventivo reativado) sempre que a versão configurada no portal for diferente ou superior à consentida.
- **FR-011**: Cada decisão tomada pelo titular (`accept_all`, `reject_non_essential`, `custom` ou `revoke`) DEVE gerar um registro persistente de comprovação de consentimento contendo: identificador único anônimo do consentimento, carimbo de data/hora em UTC, versão vigente da política, estado aceito/rejeitado de cada categoria e tipo da ação realizada, respeitando estritamente a minimização de dados (sem coletar dados pessoais diretamente identificáveis) e política de retenção definida.
- **FR-012**: O receptor de registros de comprovação de consentimento DEVE contar com proteção contra abuso de frequência (*rate limiting*) e validação de integridade da requisição, rejeitando cargas malformadas sem expor dados internos.
- **FR-013**: A renderização e o funcionamento do sistema de consentimento NÃO DEVEM invalidar nem fragmentar o cache de páginas públicas para visitantes anônimos no servidor; o documento HTML público servido não pode variar em função do cookie de consentimento.
- **FR-014**: O banner e o modal DEVEM ter impacto zero de deslocamento acumulado de layout (`CLS = 0`) usando posicionamento fixo sobreposto, carregamento não bloqueante de scripts e estilos enxutos alinhados à identidade visual do portal (azul institucional `#023C62` / `#0F172A`, laranja `#FD7B1A`, superfícies claras, tipografia Poppins e cantos arredondados harmônicos).
- **FR-015**: A interface do banner e do modal DEVE ser responsiva (*Mobile First*) e coordenar seu posicionamento e camada de empilhamento para não sobrepor nem bloquear o botão flutuante do WhatsApp nem o selo/desafio de verificação antiabuso nos formulários públicos em desktop e mobile.
- **FR-016**: O banner e o modal DEVEM atender aos critérios de acessibilidade WCAG 2.1 nível AA, incluindo papéis semânticos de diálogo (`role="dialog"`, `aria-modal="true"`, títulos vinculados), armadilha de foco (*focus trap*) enquanto o modal estiver aberto, fechamento por tecla `Esc` com devolução de foco ao gatilho, navegação integral por `Tab`/`Shift+Tab`, rótulos explícitos nos seletores de categoria e razão de contraste mínima de 4,5:1 para textos e controles.
- **FR-017**: Todos os textos do banner e do modal, rótulos de botões, categorias, inventário descritivo de cookies, prazo de validade do consentimento e versão da política DEVEM ser gerenciáveis pela interface administrativa do portal, sem exigir edição de código-fonte.
- **FR-018**: A ativação inicial, a remoção de artefatos legados de configuração (se aplicável) e a carga das categorias, textos em português (`1.0`) e links para `/politica-de-privacidade` DEVEM ocorrer de forma automatizada e idempotente no processo de atualização do portal, sem passos manuais obrigatórios em produção e sem sobrescrever customizações administrativas posteriores em deploys futuros.

### Key Entities

- **Categoria de Consentimento**: Agrupamento de finalidade de tratamento segundo a LGPD (`Estritamente Necessários`, `Desempenho e Analytics`, `Funcionais e Preferências`, `Marketing e Publicidade`), contendo nome, descrição em linguagem clara, indicador de obrigatoriedade e estado padrão.
- **Serviço / Cookie Declarado**: Item vinculado a uma categoria que descreve ao titular o recurso técnico ou integração externa (nome/padrão do cookie ou serviço, finalidade específica, fornecedor e tempo de retenção), além da regra de bloqueio/liberação e limpeza.
- **Preferência Ativa do Titular**: Estrutura armazenada no navegador do usuário contendo identificador anônimo de consentimento, versão da política aceita, data/hora da escolha e mapa booleano das categorias autorizadas.
- **Versão da Política de Cookies**: Identificador semântico administrável (ex.: `1.0`, `1.1`) que governa a validade temporal e material das preferências coletadas perante alterações nas finalidades de tratamento.
- **Registro de Comprovação de Consentimento**: Registro imutável e minimizado persistido no banco de dados para fins de auditoria e prestação de contas (Art. 8º, §2º da LGPD), contendo identificador anônimo, carimbo UTC, versão da política, mapa de categorias e classificação da ação (`accept_all`, `reject_non_essential`, `custom`, `revoke`).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Em 100% das páginas públicas abertas em sessão anônima sem consentimento prévio, zero (0) scripts não essenciais são executados e zero (0) cookies fora da categoria Estritamente Necessários são gravados antes da ação explícita do titular.
- **SC-002**: No primeiro nível do aviso de consentimento, as três opções (**"Aceitar todos"**, **"Rejeitar não essenciais"** e **"Configurar preferências"**) estão disponíveis a exatamente 1 clique de distância para decisão imediata (aceite ou rejeição) e apresentam equivalência visual mensurável (mesma altura de botão, mesma família/tamanho tipográfico e contraste ≥ 4,5:1).
- **SC-003**: A exibição do banner inicial adiciona `0,00` ao índice de mudança acumulada de layout (`CLS = 0`) nas páginas públicas auditadas em desktop e mobile.
- **SC-004**: 100% das requisições anônimas às páginas públicas cacheadas (como `/`, `/vagas`, `/estudantes`, `/para-sua-empresa` e `/sobre-nos`) mantêm acerto de cache de página sem variação ou invalidação causada pelo estado do cookie de consentimento.
- **SC-005**: Em testes de consentimento granular e de revogação pelo rodapé, 100% dos serviços de categorias desmarcadas permanecem sem execução e 100% dos cookies primários não essenciais previamente gravados sob o domínio do portal são removidos em menos de 1 segundo após salvar a revogação.
- **SC-006**: 100% das decisões de consentimento e revogação confirmadas em condições normais de rede geram registro verificável de auditoria contendo versão da política, timestamp UTC, ação e categorias, com zero (0) campos de identificação pessoal direta (sem nome, e-mail, CPF ou IP completo).
- **SC-007**: Ao incrementar a versão da política na administração (ex.: de `1.0` para `1.1`), 100% dos visitantes com preferência da versão anterior voltam a ver o banner na navegação seguinte com serviços não essenciais preventivamente bloqueados.
- **SC-008**: 100% dos fluxos interativos do banner e do modal são operáveis exclusivamente por teclado (`Tab`, `Shift+Tab`, `Enter`/`Espaço`, `Esc`) sem perda de foco e sem violações críticas ou sérias de acessibilidade WCAG 2.1 AA.
- **SC-009**: Em viewports mobile (`360px`–`414px`) e desktop (`≥1280px`), 100% dos fluxos de `/cadastro/candidato`, `/cadastro/empresa`, `/contato`, `/user/login` e `/vagas` operam sem regressão funcional e sem sobreposição bloqueante entre o aviso de consentimento, o botão flutuante de WhatsApp e o selo/desafio de verificação antiabuso.
- **SC-010**: A ativação em ambiente limpo ou produtivo conclui com zero (0) etapas manuais obrigatórias no painel para disponibilizar o banner, as quatro categorias em português e o gatilho de rodapé, preservando edições administrativas em reexecuções subsequentes de deploy.

## Roteiro Objetivo de Validação de Aceite

1. **Aba anônima (antes do aceite)**: abrir `/` e `/vagas` em janela anônima; confirmar via *Application > Cookies* e *Network* que apenas recursos estritamente necessários estão presentes, zero scripts/cookies não essenciais carregaram, os 3 botões do banner são simétricos, links para `/politica-de-privacidade` e `/termos-de-uso` funcionam e `CLS = 0`.
2. **Rejeitar não essenciais**: clicar em **"Rejeitar não essenciais"**; confirmar fechamento imediato, gravação exclusiva da preferência de rejeição (e comprovante de auditoria `reject_non_essential`), recarregar e navegar para outra rota mantendo scripts não essenciais bloqueados e banner oculto.
3. **Configuração granular**: limpar preferências ou abrir pelo rodapé, clicar em **"Configurar preferências"**, ativar apenas **Desempenho e Analytics** mantendo **Marketing e Publicidade** desmarcado e clicar em **"Salvar preferências"**; confirmar no *Network*/*DOM* que apenas o serviço/sinalização de Analytics executou, Marketing seguiu bloqueado e o comprovante `custom` foi registrado.
4. **Aceitar todos**: acionar **"Aceitar todos"**; confirmar liberação de todas as categorias opcionais sem recarregamento manual forçado e gravação do comprovante `accept_all` com versão `1.0`.
5. **Revogação pelo rodapé**: rolar até o rodapé institucional (desktop e acordeão mobile), clicar em **"Preferências de Cookies"**, desativar as categorias opcionais e salvar; confirmar gravação do comprovante `revoke`, limpeza dos cookies não essenciais do domínio em *Application > Cookies* e bloqueio na navegação seguinte.
6. **Versionamento da política**: alterar a versão da política de `1.0` para `1.1` na administração; recarregar a página no navegador que já possuía aceite `1.0` e confirmar reaparecimento automático do banner com bloqueio preventivo restaurado.
7. **Integração com formulários, cache e elementos flutuantes**: validar envio e funcionamento normal em `/cadastro/candidato`, `/cadastro/empresa`, `/contato`, `/user/login` (incluindo verificação antiabuso) e filtros em `/vagas`, confirmar headers de cache nas páginas anônimas e inspecionar visualmente a convivência com o botão flutuante de WhatsApp e o selo de verificação em mobile (`390px`) e desktop (`1440px`).

## Assumptions

- **Auditoria de baseline confirmada no repositório**:
  - O aviso atual de fachada reside exclusivamente em `themes/custom/default/src/js/global.js` (`Drupal.behaviors.defaultLgpdBanner`, cookie `lgpd_consent`) e `themes/custom/default/src/css/style.css` (seletores `.lgpd-cookie-banner*` e regra de deslocamento do `.grecaptcha-badge`), compilados em `themes/custom/default/dist/`; não há blocos ou módulos legados de cookies em `config/sync/`.
  - Atualmente o portal emite apenas cookies de sessão autenticada (`SESS*`/`SSESS*`), tokens de formulário e a verificação antiabuso Google reCAPTCHA v3/v2 restrita às rotas de formulários públicos (`063-recaptcha-formularios-anonimos`); fontes (`Poppins`/`Inter`), `Bootstrap` e `FontAwesome` são auto-hospedados localmente (`060`/`062`), e a busca de CEP ocorre via proxy interno (`/api/cep/{cep}`). Não há tags ativas de Google Analytics, Tag Manager ou Meta Pixel hoje, devendo a solução deixar o bloqueador declarativo e as 4 categorias prontos para uso imediato pela operação.
- **Classificação legal da verificação antiabuso em formulários públicos**: o mecanismo de proteção contra bots em login, recuperação de senha, cadastros e contato (feature `063`) enquadra-se como **Estritamente Necessário** à segurança e prevenção a fraudes/abuso do portal, sendo mantido funcional nessas páginas mesmo quando o titular rejeita categorias não essenciais, mas devendo constar explicitamente listado e explicado no inventário da categoria "Estritamente Necessários".
- **Abrangência para usuários autenticados**: diferentemente da fachada anterior (que suprimia o banner para qualquer usuário autenticado), a coleta e a revogação de consentimento aplicam-se tanto a visitantes anônimos quanto a candidatos e empresas autenticados.
- **Validade e retenção padrão**:
  - Validade padrão do cookie de preferência de consentimento no navegador: **180 dias** (configurável pela administração), renovada a cada manifestação do titular ou invalidada antes caso a versão da política seja incrementada.
  - Prazo padrão de retenção dos registros anônimos de comprovação de consentimento no banco de dados: **5 anos (60 meses)** para fins de comprovação regulatória/judicial (Art. 8º, §2º da LGPD), com rotina automática de expurgo após o vencimento, configurável na administração.
- **Decisões arquiteturais delegadas ao `/speckit-plan` (`plan.md`)**:
  - O comparativo técnico (ADR) entre módulos consolidados do ecossistema Drupal 11 (`drupal/klaro` 3.1.x vs `drupal/cookies` 2.x vs solução modular enxuta, ou composição híbrida `drupal/klaro` + submódulo/extensão leve para versionamento e auditoria server-side) será formalizado em `research.md` e `plan.md`.
  - A modelagem exata da tabela de auditoria no PostgreSQL 16 (`hook_schema`), o endpoint assíncrono protegido contra abuso e o fluxo de limpeza em `cron` serão detalhados em `data-model.md`, `contracts/` e `plan.md`.
- **Disciplina de engenharia e skills**: durante `/speckit-plan`, `/speckit-tasks` e `/speckit-implement`, aplicar as práticas de modularidade, modelagem de domínio clara e código testável inspiradas em `mattpocock/skills` (`to-spec`, `improve-codebase-architecture`, `design-an-interface`) combinadas com a disciplina **ponytail** (`dietrichgebert/ponytail` — menor diff completo, remoção de código morto antes de adição e explicitação ao final do que não foi verificado e eventuais riscos residuais).

## Dependencies

- Páginas institucionais legais já publicadas em `/politica-de-privacidade` e `/termos-de-uso` (`custom_configs_update_11089` / feature `059`).
- Rodapé institucional customizado (`block--default-footer.html.twig` / feature `008` e `065`), onde será integrado o gatilho permanente **"Preferências de Cookies"** na coluna Institucional.
- Proteção antiabuso em formulários anônimos (`063-recaptcha-formularios-anonimos`) e botão flutuante de WhatsApp (`default_whatsapp`), cujas camadas visuais devem coexistir sem colisão com o aviso de consentimento.
- Pipeline de build de assets do tema (`themes/custom/default` via Vite — feature `060`) e agregação nativa de CSS/JS (`060`/`062`).
- Governança de deploy automatizado e preservação de configuração ativa em produção (`070-script-deploy-producao` e `071-config-prod-owned`: `config_ignore=*` em produção exige que instalação de módulo, criação de tabela, seeds de categorias/textos e limpeza sejam aplicados via `hook_update_N` idempotente, acompanhados de `drush cex` para `config/sync` como baseline/documentação).

## Guardião do Escopo (PRD)

Esta feature introduz alterações **estruturais** que disparam a governança do **Guardião do Escopo** (`PRD.md` §8 e regra `estagio-prd-guardian.mdc`), pois envolverá:

1. **Dependências (`composer.json`)**: caso o ADR em `plan.md` confirme a adoção de módulo contrib (ex.: `drupal/klaro`) → afeta **`PRD.md` §4.2 (Módulos contrib)**.
2. **Módulos custom, schema, rotas e configurações (`modules/custom/`, `*.routing.yml`, `*.schema.yml`, `*.install`, `config/sync/`)**: criação da persistência de comprovação de consentimento LGPD, endpoint assíncrono de registro de auditoria, versionamento de política e configurações exportadas → afeta **`PRD.md` §4.3 (Módulos custom)**, **`PRD.md` §5.1 (Endpoints JSON auxiliares)**, **`PRD.md` §6.4 (Segurança / Privacidade LGPD)**, **`PRD.md` §7 (M7 — Hardening & Go-live)** e **`PRD.md` §10 (Apêndice — Rotas custom)**, além de menção pontual ao link **"Preferências de Cookies"** no bloco `footer` em **`PRD.md` §3.6**.

**Informe explícito ao Product Owner**: **Sim — estas alterações estruturais exigem atualização cirúrgica no `PRD.md`** (restrita exclusivamente às seções listadas acima, sem reescrever o restante do documento). *Deseja autorizar a atualização cirúrgica do `PRD.md` durante a implementação desta feature?*
