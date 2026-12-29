"""Gera o PDF breve para o cliente sobre o cadastro de estudante.

Uso (a partir da raiz do repo):
    python docs/cadastro/gerar-pdf-explicacao-cliente.py
"""

from __future__ import annotations

import os
from pathlib import Path

from fpdf import FPDF
from PIL import Image, ImageDraw, ImageFont

BASE = Path(__file__).resolve().parent
IMG = BASE / "img"
OUT = BASE / "explicacao-cliente-cadastro-estudante.pdf"
FONT_DIR = Path(os.environ.get("ARIAL_DIR", r"C:\Windows\Fonts"))

NAVY = (0, 48, 96)
ORANGE = (253, 123, 26)
GRAY = (90, 98, 110)
TEXT = (30, 30, 30)
GREEN = (27, 122, 74)
RED = (176, 52, 52)
LIGHT = (244, 246, 249)
OK_BG = (232, 244, 236)
WARN_BG = (255, 244, 230)


def font(size: int, bold: bool = False) -> ImageFont.FreeTypeFont:
    name = "arialbd.ttf" if bold else "arial.ttf"
    return ImageFont.truetype(str(FONT_DIR / name), size)


def rounded(draw: ImageDraw.ImageDraw, box, fill, radius=18) -> None:
    draw.rounded_rectangle(box, radius=radius, fill=fill)


def draw_arrow(draw: ImageDraw.ImageDraw, x1: int, y: int, x2: int, color=ORANGE) -> None:
    draw.line((x1, y, x2 - 12, y), fill=color, width=6)
    draw.polygon([(x2, y), (x2 - 16, y - 10), (x2 - 16, y + 10)], fill=color)


def recortar(origem: Path, destino: Path, box: tuple[int, int, int, int]) -> None:
    im = Image.open(origem)
    im.crop(box).save(destino)


def preparar_prints() -> None:
    IMG.mkdir(exist_ok=True)
    # Remove a barra preta do admin e sobras inferiores.
    recortar(IMG / "edicao-instituicao-estado.png", IMG / "print-instituicao.png", (20, 70, 700, 545))
    recortar(IMG / "edicao-duracao-matricula.png", IMG / "print-curso.png", (20, 88, 700, 545))
    recortar(IMG / "lista-estudantes-prod-recorte.png", IMG / "print-lista.png", (0, 70, 1024, 452))


def altura_imagem(path: Path, largura: float) -> float:
    with Image.open(path) as im:
        return largura * im.height / im.width


def gerar_diagramas() -> None:
    IMG.mkdir(exist_ok=True)
    preparar_prints()

    # 1. Antes e depois do caminho do dado
    w, h = 1400, 520
    im = Image.new("RGB", (w, h), "white")
    d = ImageDraw.Draw(im)
    d.text((40, 24), "O caminho do dado do estudante", font=font(32, True), fill=NAVY)

    rounded(d, (40, 100, 360, 280), (232, 240, 250))
    d.text((70, 130), "1. Cadastro", font=font(26, True), fill=NAVY)
    d.text((70, 175), "O estudante preenche", font=font(22), fill=TEXT)
    d.text((70, 210), "curso, instituição", font=font(22), fill=TEXT)
    d.text((70, 245), "e demais dados.", font=font(22), fill=TEXT)

    draw_arrow(d, 380, 190, 470)

    rounded(d, (490, 100, 860, 280), WARN_BG)
    d.text((520, 130), "2. Antes", font=font(26, True), fill=ORANGE)
    d.text((520, 175), "Parte dos dados", font=font(22), fill=TEXT)
    d.text((520, 210), "não aparecia ou", font=font(22), fill=TEXT)
    d.text((520, 245), "não era gravada.", font=font(22), fill=TEXT)

    draw_arrow(d, 880, 190, 970)

    rounded(d, (990, 100, 1360, 280), OK_BG)
    d.text((1020, 130), "3. Agora", font=font(26, True), fill=GREEN)
    d.text((1020, 175), "O cadastro grava", font=font(22), fill=TEXT)
    d.text((1020, 210), "e a edição mostra", font=font(22), fill=TEXT)
    d.text((1020, 245), "o mesmo conjunto.", font=font(22), fill=TEXT)

    rounded(d, (40, 330, 1360, 480), LIGHT)
    d.text((70, 360), "Resumo", font=font(24, True), fill=NAVY)
    d.text((70, 405), "O estudante preenchia o formulário. Alguns dados se perdiam ou ficavam difíceis de ver.", font=font(22), fill=TEXT)
    d.text((70, 440), "A correção faz o cadastro, a edição e a consulta mostrarem as mesmas informações.", font=font(22), fill=TEXT)
    im.save(IMG / "diagrama-caminho.png")

    # 2. Três problemas
    w, h = 1400, 430
    im = Image.new("RGB", (w, h), "white")
    d = ImageDraw.Draw(im)
    cards = [
        ((40, 30, 460, 400), "1", "Campos escondidos", "Na edição do usuário,\nalguns dados do cadastro\nnão apareciam, como\nduração do curso."),
        ((490, 30, 910, 400), "2", "Dado descartado", "O formulário pedia número,\nCEP e estado da instituição.\nO sistema não gravava\nesses três campos."),
        ((940, 30, 1360, 400), "3", "Contas antigas", "Em cadastros anteriores,\ncurso, RG e matrícula\nforam pedidos e não\nficaram salvos."),
    ]
    for box, num, title, body in cards:
        rounded(d, box, LIGHT)
        cx = box[0] + 36
        cy = box[1] + 36
        d.ellipse((cx, cy, cx + 54, cy + 54), fill=ORANGE)
        d.text((cx + 16, cy + 10), num, font=font(28, True), fill="white")
        d.text((box[0] + 36, box[1] + 110), title, font=font(26, True), fill=NAVY)
        y = box[1] + 165
        for line in body.split("\n"):
            d.text((box[0] + 36, y), line, font=font(22), fill=TEXT)
            y += 36
    im.save(IMG / "diagrama-problemas.png")

    # 3. Significado do traço
    w, h = 1400, 360
    im = Image.new("RGB", (w, h), "white")
    d = ImageDraw.Draw(im)
    rounded(d, (40, 30, 680, 330), OK_BG)
    d.text((70, 55), "Curso preenchido", font=font(26, True), fill=GREEN)
    d.text((70, 110), "Psicologia", font=font(36, True), fill=NAVY)
    d.text((70, 175), "O nome do curso está gravado.", font=font(22), fill=TEXT)
    d.text((70, 215), "Cadastro recente já mostra", font=font(22), fill=TEXT)
    d.text((70, 255), "essa informação na lista.", font=font(22), fill=TEXT)

    rounded(d, (720, 30, 1360, 330), WARN_BG)
    d.text((750, 55), "Traço na coluna Curso", font=font(26, True), fill=ORANGE)
    d.text((750, 110), "—", font=font(48, True), fill=NAVY)
    d.text((750, 175), "O nome do curso ainda não", font=font(22), fill=TEXT)
    d.text((750, 215), "está gravado. A conta continua", font=font(22), fill=TEXT)
    d.text((750, 255), "válida e não precisa ser refeita.", font=font(22), fill=TEXT)
    im.save(IMG / "diagrama-traco.png")

    # 4. Contas antigas: o que ficou e o que falta
    w, h = 1400, 380
    im = Image.new("RGB", (w, h), "white")
    d = ImageDraw.Draw(im)
    rounded(d, (40, 30, 680, 350), OK_BG)
    d.text((70, 55), "Continua salvo", font=font(26, True), fill=GREEN)
    for i, item in enumerate(["Nome do estudante", "Telefone", "Cidade", "Nome da instituição"]):
        y = 118 + i * 50
        d.ellipse((72, y + 4, 92, y + 24), fill=GREEN)
        d.line((77, y + 14, 82, y + 20), fill="white", width=3)
        d.line((82, y + 20, 89, y + 9), fill="white", width=3)
        d.text((104, y), item, font=font(24), fill=TEXT)

    rounded(d, (720, 30, 1360, 350), WARN_BG)
    d.text((750, 55), "Ainda em branco nas contas antigas", font=font(24, True), fill=ORANGE)
    for i, item in enumerate(["Nome do curso", "RG e matrícula", "Número, CEP e estado", "da instituição"]):
        d.text((750, 115 + i * 50), "•  " + item, font=font(24), fill=TEXT)
    im.save(IMG / "diagrama-contas.png")


class ClientePDF(FPDF):
    def header(self) -> None:
        if self.page_no() == 1:
            return
        self.set_font("Arial", "", 8)
        self.set_text_color(*GRAY)
        self.cell(0, 6, "Eu Sou Estágio  ·  Cadastro de estudante", align="L")
        self.ln(8)

    def footer(self) -> None:
        self.set_y(-12)
        self.set_font("Arial", "", 8)
        self.set_text_color(*GRAY)
        self.cell(0, 6, f"Página {self.page_no()}", align="C")


def titulo(pdf: FPDF, texto: str) -> None:
    pdf.ln(2)
    pdf.set_font("Arial", "B", 13)
    pdf.set_text_color(*NAVY)
    pdf.cell(0, 8, texto, new_x="LMARGIN", new_y="NEXT")
    pdf.set_draw_color(*ORANGE)
    pdf.set_line_width(0.6)
    y = pdf.get_y()
    pdf.line(pdf.l_margin, y, pdf.l_margin + 26, y)
    pdf.ln(3)
    pdf.set_text_color(*TEXT)


def paragrafo(pdf: FPDF, texto: str) -> None:
    pdf.set_font("Arial", "", 10.5)
    pdf.set_text_color(*TEXT)
    pdf.multi_cell(0, 5.7, texto, align="L", new_x="LMARGIN", new_y="NEXT")
    pdf.ln(1.2)


def imagem(pdf: FPDF, path: Path, largura: float) -> None:
    if pdf.get_y() + 40 > pdf.h - 18:
        pdf.add_page()
    pdf.image(str(path), w=largura)
    pdf.ln(2)


def legenda(pdf: FPDF, texto: str) -> None:
    pdf.set_font("Arial", "", 8.5)
    pdf.set_text_color(*GRAY)
    pdf.multi_cell(0, 4.6, texto, align="L", new_x="LMARGIN", new_y="NEXT")
    pdf.ln(1.5)
    pdf.set_text_color(*TEXT)


def main() -> None:
    gerar_diagramas()

    pdf = ClientePDF(format="A4")
    pdf.add_font("Arial", "", str(FONT_DIR / "arial.ttf"))
    pdf.add_font("Arial", "B", str(FONT_DIR / "arialbd.ttf"))
    pdf.set_margins(14, 14, 14)
    pdf.set_auto_page_break(auto=True, margin=16)
    pdf.set_title("Cadastro de estudante: o que foi identificado e resolvido")
    pdf.set_author("Eu Sou Estágio")
    pdf.add_page()

    pdf.set_fill_color(*NAVY)
    pdf.rect(0, 0, pdf.w, 36, style="F")
    pdf.set_xy(14, 9)
    pdf.set_font("Arial", "B", 17)
    pdf.set_text_color(255, 255, 255)
    pdf.multi_cell(0, 8, "Cadastro de estudante", align="L")
    pdf.set_x(14)
    pdf.set_font("Arial", "", 11)
    pdf.cell(0, 7, "O que foi identificado, o que foi resolvido e o que os traços significam")
    pdf.set_y(42)
    pdf.set_font("Arial", "", 9.5)
    pdf.set_text_color(*GRAY)
    pdf.cell(0, 6, "Eu Sou Estágio  ·  29 de dezembro de 2026  ·  Explicação para o cliente")
    pdf.ln(8)

    titulo(pdf, "Em poucas palavras")
    paragrafo(
        pdf,
        "O cadastro do estudante pedia várias informações. Parte delas não aparecia "
        "com clareza na edição do usuário, e alguns dados da instituição não eram gravados. "
        "Isso foi corrigido. Os cadastros que já existiam foram preservados.",
    )
    imagem(pdf, IMG / "diagrama-caminho.png", 182)

    titulo(pdf, "O que foi identificado")
    paragrafo(pdf, "Foram encontrados três pontos:")
    imagem(pdf, IMG / "diagrama-problemas.png", 182)

    pdf.add_page()
    titulo(pdf, "O que foi resolvido")
    paragrafo(
        pdf,
        "A edição do usuário agora mostra os mesmos dados do cadastro. "
        "Número, CEP e estado da instituição passam a ser gravados. "
        "Nome, telefone e instituição das contas antigas foram preservados.",
    )
    paragrafo(pdf, "Prints da edição do usuário depois da correção:")

    y = pdf.get_y()
    h1 = altura_imagem(IMG / "print-instituicao.png", 88)
    h2 = altura_imagem(IMG / "print-curso.png", 88)
    pdf.image(str(IMG / "print-instituicao.png"), x=14, y=y, w=88)
    pdf.image(str(IMG / "print-curso.png"), x=108, y=y, w=88)
    pdf.set_y(y + max(h1, h2) + 2)
    pdf.set_font("Arial", "", 8.5)
    pdf.set_text_color(*GRAY)
    pdf.set_x(14)
    pdf.cell(88, 5, "Instituição com número, CEP e estado.", align="C")
    pdf.set_x(108)
    pdf.cell(88, 5, "Nome do curso e duração visíveis.", align="C")
    pdf.ln(8)
    pdf.set_text_color(*TEXT)

    titulo(pdf, "O que os traços da lista significam")
    paragrafo(
        pdf,
        "Na lista de estudantes, a coluna Curso mostra o nome do curso gravado. "
        "Quando aparece um traço, esse nome ainda não está salvo.",
    )
    imagem(pdf, IMG / "print-lista.png", 182)
    legenda(
        pdf,
        "Lista de produção. O cadastro mais recente já mostra Psicologia. "
        "Os traços estão nas contas anteriores.",
    )

    pdf.add_page()
    imagem(pdf, IMG / "diagrama-traco.png", 182)
    titulo(pdf, "Contas que já existiam")
    paragrafo(
        pdf,
        "A atualização preservou os cadastros existentes. O que já estava salvo continua salvo. "
        "O que nunca foi gravado permanece em branco até o estudante completar o perfil.",
    )
    imagem(pdf, IMG / "diagrama-contas.png", 182)
    paragrafo(
        pdf,
        "Não é necessário criar outra conta. No próximo acesso, o estudante preenche "
        "os dados que faltam. Número, CEP e estado da instituição também ficam em branco "
        "nas contas feitas antes desta correção, porque esses três campos ainda não eram gravados.",
    )

    titulo(pdf, "Como explicar em uma frase")
    pdf.set_fill_color(*OK_BG)
    x = pdf.l_margin
    w = pdf.w - pdf.l_margin - pdf.r_margin
    texto = (
        "Corrigimos o cadastro para gravar e mostrar todos os dados do estudante. "
        "As contas antigas foram preservadas. O traço na coluna Curso indica apenas "
        "que o nome do curso ainda não está salvo, e o estudante completa isso no perfil."
    )
    pdf.set_font("Arial", "", 11)
    linhas = pdf.multi_cell(w - 8, 6, texto, dry_run=True, output="LINES")
    h = 8 + len(linhas) * 6
    y = pdf.get_y()
    pdf.rect(x, y, w, h, style="F")
    pdf.set_xy(x + 4, y + 4)
    pdf.set_text_color(*TEXT)
    pdf.multi_cell(w - 8, 6, texto)
    pdf.ln(6)

    titulo(pdf, "Próximo passo")
    paragrafo(
        pdf,
        "Orientar os estudantes com traço na coluna Curso a entrar no site, abrir o perfil "
        "e completar nome do curso, RG e matrícula. Depois de salvar, a lista passa a mostrar o curso.",
    )

    pdf.output(str(OUT))
    print(f"PDF gerado: {OUT} ({pdf.page_no()} página(s))")


if __name__ == "__main__":
    main()
