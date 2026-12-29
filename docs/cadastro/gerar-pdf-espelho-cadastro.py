"""Gera o PDF sobre o espelhamento do cadastro de candidato no usuário Drupal.

Uso (a partir da raiz do repo):
    python docs/cadastro/gerar-pdf-espelho-cadastro.py

Requer: fpdf2. Usa Arial do Windows (ou defina ARIAL_DIR).
"""

from __future__ import annotations

import os
from pathlib import Path

from fpdf import FPDF

FONT_DIR = Path(os.environ.get("ARIAL_DIR", r"C:\Windows\Fonts"))
OUT = Path(__file__).with_name("espelho-cadastro-candidato.pdf")

NAVY = (0, 48, 96)
ORANGE = (253, 123, 26)
GRAY = (90, 98, 110)
TEXT = (30, 30, 30)
ROW_ALT = (244, 246, 249)
OK_BG = (232, 244, 236)
WARN_BG = (255, 244, 230)


class Guia(FPDF):
    def header(self) -> None:
        if self.page_no() == 1:
            return
        self.set_font("Arial", "", 8)
        self.set_text_color(*GRAY)
        self.cell(0, 6, "Eu Sou Estágio  ·  Cadastro de candidato no usuário Drupal", align="L")
        self.ln(8)

    def footer(self) -> None:
        self.set_y(-12)
        self.set_font("Arial", "", 8)
        self.set_text_color(*GRAY)
        self.cell(0, 6, f"Página {self.page_no()}", align="C")


def titulo(pdf: FPDF, texto: str) -> None:
    pdf.ln(3)
    pdf.set_font("Arial", "B", 13)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 8, texto, new_x="LMARGIN", new_y="NEXT")
    pdf.set_draw_color(*ORANGE)
    pdf.set_line_width(0.6)
    y = pdf.get_y()
    pdf.line(pdf.l_margin, y, pdf.l_margin + 28, y)
    pdf.ln(3)
    pdf.set_text_color(*TEXT)
    pdf.set_font("Arial", "", 10.5)


def paragrafo(pdf: FPDF, texto: str) -> None:
    pdf.set_font("Arial", "", 10.5)
    pdf.set_text_color(*TEXT)
    pdf.multi_cell(0, 5.8, texto, align="L", new_x="LMARGIN", new_y="NEXT")
    pdf.ln(1.4)


def lista(pdf: FPDF, itens: list[str], numbered: bool = False) -> None:
    pdf.set_font("Arial", "", 10.5)
    pdf.set_text_color(*TEXT)
    for i, item in enumerate(itens, 1):
        prefix = f"{i}. " if numbered else "• "
        pdf.set_x(pdf.l_margin)
        pdf.multi_cell(0, 5.8, f"{prefix}{item}", align="L", new_x="LMARGIN", new_y="NEXT")
        pdf.ln(0.6)
    pdf.ln(0.8)


def caixa(pdf: FPDF, titulo_caixa: str, texto: str, fundo: tuple[int, int, int]) -> None:
    pdf.ln(1)
    x = pdf.l_margin
    w = pdf.w - pdf.l_margin - pdf.r_margin
    pdf.set_font("Arial", "", 10.5)
    linhas = pdf.multi_cell(w - 8, 5.6, texto, dry_run=True, output="LINES")
    h = 10 + len(linhas) * 5.6 + 4
    if pdf.get_y() + h > pdf.h - 18:
        pdf.add_page()
    y = pdf.get_y()
    pdf.set_fill_color(*fundo)
    pdf.rect(x, y, w, h, style="F")
    pdf.set_xy(x + 4, y + 3)
    pdf.set_font("Arial", "B", 10.5)
    pdf.set_text_color(*NAVY)
    pdf.cell(w - 8, 6, titulo_caixa, new_x="LMARGIN", new_y="NEXT")
    pdf.set_x(x + 4)
    pdf.set_font("Arial", "", 10.5)
    pdf.set_text_color(*TEXT)
    pdf.multi_cell(w - 8, 5.6, texto, align="L")
    pdf.set_y(y + h + 2)


def tabela(pdf: FPDF, cabecalhos: list[str], linhas: list[list[str]], larguras: list[float]) -> None:
    pdf.set_font("Arial", "B", 9.5)
    pdf.set_fill_color(*NAVY)
    pdf.set_text_color(255, 255, 255)
    for w, h in zip(larguras, cabecalhos):
        pdf.cell(w, 8, f" {h}", border=0, fill=True)
    pdf.ln()
    pdf.set_text_color(*TEXT)
    pdf.set_font("Arial", "", 9.5)
    for idx, row in enumerate(linhas):
        nlinhas = max(
            len(pdf.multi_cell(w - 2, 5.2, c, align="L", dry_run=True, output="LINES"))
            for w, c in zip(larguras, row)
        )
        h = nlinhas * 5.2 + 3
        if pdf.get_y() + h > pdf.h - 18:
            pdf.add_page()
        y0 = pdf.get_y()
        x0 = pdf.l_margin
        if idx % 2 == 0:
            pdf.set_fill_color(*ROW_ALT)
            pdf.rect(x0, y0, sum(larguras), h, style="F")
        x = x0
        for w, c in zip(larguras, row):
            pdf.set_xy(x + 1, y0 + 1.5)
            pdf.multi_cell(w - 2, 5.2, c, align="L", new_x="RIGHT", new_y="TOP")
            x += w
        pdf.set_y(y0 + h)
    pdf.ln(2)


def main() -> None:
    pdf = Guia(format="A4")
    pdf.add_font("Arial", "", str(FONT_DIR / "arial.ttf"))
    pdf.add_font("Arial", "B", str(FONT_DIR / "arialbd.ttf"))
    pdf.set_margins(16, 16, 16)
    pdf.set_auto_page_break(auto=True, margin=16)
    pdf.set_title("Cadastro de candidato no usuário Drupal")
    pdf.set_author("Eu Sou Estágio")
    pdf.add_page()

    pdf.set_fill_color(*NAVY)
    pdf.rect(0, 0, pdf.w, 38, style="F")
    pdf.set_xy(16, 10)
    pdf.set_font("Arial", "B", 18)
    pdf.set_text_color(255, 255, 255)
    pdf.multi_cell(0, 8, "Cadastro de candidato no usuário Drupal", align="L")
    pdf.set_x(16)
    pdf.set_font("Arial", "", 11)
    pdf.cell(0, 7, "Problema de base, correção e contas já existentes em produção")
    pdf.set_y(44)
    pdf.set_text_color(*TEXT)
    pdf.set_font("Arial", "", 10)
    pdf.set_text_color(*GRAY)
    pdf.cell(0, 6, "Eu Sou Estágio  ·  29 de dezembro de 2026  ·  Documento operacional")
    pdf.ln(8)

    titulo(pdf, "1. Para que serve este documento")
    paragrafo(
        pdf,
        "Este texto explica o problema encontrado no cadastro de estudante, a correção "
        "aplicada e o que acontece com os usuários que já estavam cadastrados em produção. "
        "Ele serve para quem sobe o código e para quem confere as contas depois do deploy.",
    )

    titulo(pdf, "2. O problema de base")
    paragrafo(
        pdf,
        "O formulário público /cadastro/candidato e a edição nativa do Drupal em "
        "/user/{uid}/edit não são a mesma tela. O cadastro público coleta o conjunto "
        "completo de dados do estudante. A edição do usuário no Drupal usa o formulário "
        "padrão da entidade User. Por isso alguns dados pareciam não existir na edição "
        "administrativa, mesmo tendo sido pedidos no cadastro.",
    )
    paragrafo(pdf, "Havia quatro falhas concretas:")
    lista(
        pdf,
        [
            "Duração do curso e cursos extracurriculares estavam ocultos na edição do usuário.",
            "Nome do curso e número da matrícula existiam, mas ficavam longe dos demais campos acadêmicos. A lista misturava dados de estudante e de empresa.",
            "A visualização /user/{uid} não mostrava RG, nome do curso, duração, matrícula nem extracurriculares.",
            "O cadastro pedia número, CEP e estado da instituição de ensino, mas o sistema não gravava esses três dados. Nome, endereço, bairro e cidade eram salvos; número, CEP e estado eram descartados.",
        ],
        numbered=True,
    )
    caixa(
        pdf,
        "Efeito prático",
        "Quem abria a edição do usuário no Drupal não via o mesmo conjunto do cadastro. "
        "Além disso, parte do endereço da instituição se perdia na gravação, mesmo quando "
        "o estudante preenchia o formulário público.",
        WARN_BG,
    )

    titulo(pdf, "3. A correção")
    paragrafo(
        pdf,
        "A correção alinha formulário, visualização e persistência. O cadastro público "
        "não foi redesenhado. Os campos administrativos não passaram a ser obrigatórios: "
        "curso, RG e matrícula continuam obrigatórios no cadastro público e no painel do estudante.",
    )
    lista(
        pdf,
        [
            "A instituição de ensino passou a gravar e exibir número, CEP e estado, no cadastro, no painel do estudante, na ficha do moderador e no perfil.",
            "A edição do usuário no Drupal passou a mostrar duração do curso e cursos extracurriculares.",
            "Os campos do candidato foram reordenados na mesma sequência do cadastro: dados pessoais, filiação, endereço, contato, instituição, informações acadêmicas, extracurriculares, experiências, complementares e termo.",
            "Os campos de empresa permanecem no mesmo usuário, em grupo próprio, sem apagar nada.",
            "A visualização /user/{uid} passou a incluir RG, nome do curso, duração, matrícula e extracurriculares.",
        ],
    )
    paragrafo(
        pdf,
        "Em produção, a estrutura nova sobe pelos hooks 11139 e 11140, executados no "
        "updatedb. O import de configuração sozinho não aplica essa mudança, porque a "
        "produção preserva o que já está no admin.",
    )

    titulo(pdf, "4. Usuários já cadastrados em produção")
    caixa(
        pdf,
        "Regra principal",
        "O deploy não reescreve valores já gravados. Contas antigas não perdem nome, "
        "telefone, endereço, instituição nem qualquer outro dado que já estava salvo.",
        OK_BG,
    )
    paragrafo(
        pdf,
        "Depois da atualização, a edição e a visualização do usuário passam a mostrar "
        "o conjunto completo de campos. O que já tinha valor aparece preenchido. O que "
        "nunca foi gravado aparece vazio, até alguém preencher.",
    )

    pdf.set_font("Arial", "B", 11)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 7, "O que permanece e o que pode aparecer vazio", new_x="LMARGIN", new_y="NEXT")
    pdf.ln(1)
    tabela(
        pdf,
        ["Situação", "O que acontece depois do deploy"],
        [
            [
                "Dado já gravado",
                "Continua igual. Exemplo: nome, telefone, nome da instituição, escolaridade.",
            ],
            [
                "Número, CEP e estado da instituição",
                "Ficam vazios nas contas antigas, porque esses campos não existiam no banco. O cadastro antigo pedia o dado e o sistema descartava.",
            ],
            [
                "Curso, duração, matrícula, RG ou extracurriculares sem valor",
                "Continuam vazios se nunca foram salvos. O deploy não inventa esses dados.",
            ],
            [
                "Cadastro novo depois da correção",
                "Grava o conjunto completo, inclusive número, CEP e estado da instituição, e mostra tudo na edição do Drupal.",
            ],
        ],
        [52, 126],
    )

    paragrafo(
        pdf,
        "Campo vazio em conta antiga não significa que o deploy apagou o cadastro. "
        "Significa que aquele valor nunca chegou a ser armazenado. Não é necessário "
        "recriar a conta.",
    )
    paragrafo(
        pdf,
        "Estudantes que ainda estiverem sem nome do curso, RG ou número de matrícula "
        "continuam no fluxo de adaptação já existente: no próximo login, o sistema pede "
        "para completar o perfil. Esta atualização não dispara um novo aviso em massa.",
    )

    titulo(pdf, "5. O que conferir depois do deploy")
    paragrafo(
        pdf,
        "Só enviar o código não basta. Em produção é preciso rodar a atualização do "
        "banco (updatedb), já incluída na esteira ./scripts/deploy-prod.sh.",
    )
    lista(
        pdf,
        [
            "Abra a edição de um estudante real em /user/{uid}/edit.",
            "Confirme que nome, telefone e instituição atuais permanecem iguais.",
            "Confirme que aparecem nome do curso, duração, matrícula, extracurriculares e, na instituição, número, CEP e estado.",
            "Se um valor que já estava preenchido sumir, interrompa a conferência e registre o uid. Campo vazio em conta antiga é esperado; campo preenchido que desapareceu, não.",
            "Abra também /user/{uid} e a ficha do moderador para ver se os mesmos dados aparecem na consulta.",
        ],
        numbered=True,
    )

    titulo(pdf, "6. Perguntas comuns")
    pdf.set_font("Arial", "B", 10.5)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 6, "O deploy apaga cadastros antigos?", new_x="LMARGIN", new_y="NEXT")
    paragrafo(pdf, "Não. A atualização só cria campos e ajusta a exibição. Os valores já salvos ficam como estavam.")

    pdf.set_font("Arial", "B", 10.5)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 6, "Por que número, CEP e estado da instituição estão vazios nas contas antigas?", new_x="LMARGIN", new_y="NEXT")
    paragrafo(
        pdf,
        "Porque o sistema antigo não gravava esses três dados. Eles passam a existir no banco a partir desta correção, mas só serão preenchidos quando alguém informar de novo.",
    )

    pdf.set_font("Arial", "B", 10.5)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 6, "O estudante antigo precisa criar outra conta?", new_x="LMARGIN", new_y="NEXT")
    paragrafo(pdf, "Não. A conta continua válida. Se faltar curso, RG ou matrícula, a pessoa completa o perfil no próximo acesso.")

    pdf.set_font("Arial", "B", 10.5)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 6, "O administrador precisa preencher à mão todos os cadastros antigos?", new_x="LMARGIN", new_y="NEXT")
    paragrafo(
        pdf,
        "Não. A conferência inicial é abrir uma conta real e ver se os dados já gravados continuam lá. O preenchimento do que nunca foi salvo fica com o estudante, no perfil, ou com quem editar o cadastro depois.",
    )

    titulo(pdf, "7. Endereços úteis")
    lista(
        pdf,
        [
            "Cadastro público: https://eusouestagio.com.br/cadastro/candidato",
            "Login: https://eusouestagio.com.br/user/login",
            "Edição do usuário no Drupal: https://eusouestagio.com.br/user/{uid}/edit",
            "Visualização do usuário: https://eusouestagio.com.br/user/{uid}",
            "Perfil do estudante: https://eusouestagio.com.br/painel/estudante/perfil",
            "Lista de estudantes: https://eusouestagio.com.br/painel/moderador/candidatos/lista",
        ],
    )

    pdf.output(str(OUT))
    print(f"PDF gerado: {OUT} ({pdf.page_no()} página(s))")


if __name__ == "__main__":
    main()
