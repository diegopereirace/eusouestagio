"""Gera o PDF único para o cliente sobre o cadastro de estudante.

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
    recortar(IMG / "edicao-instituicao-estado.png", IMG / "print-instituicao.png", (20, 70, 700, 545))
    recortar(IMG / "edicao-duracao-matricula.png", IMG / "print-curso.png", (20, 88, 700, 545))
    recortar(IMG / "edicao-matricula.png", IMG / "print-matricula.png", (20, 70, 700, 620))
    recortar(IMG / "lista-estudantes-prod-recorte.png", IMG / "print-lista.png", (0, 70, 1024, 452))


def altura_imagem(path: Path, largura: float) -> float:
    with Image.open(path) as im:
        return largura * im.height / im.width


def gerar_diagramas() -> None:
    IMG.mkdir(exist_ok=True)
    preparar_prints()

    w, h = 1400, 280
    im = Image.new("RGB", (w, h), "white")
    d = ImageDraw.Draw(im)

    rounded(d, (40, 30, 400, 250), (232, 240, 250))
    d.text((70, 55), "1. Na tela", font=font(26, True), fill=NAVY)
    d.text((70, 110), "O cadastro pedia", font=font(22), fill=TEXT)
    d.text((70, 145), "curso, RG e matrícula.", font=font(22), fill=TEXT)
    d.text((70, 180), "O estudante preenchia.", font=font(22), fill=TEXT)

    draw_arrow(d, 420, 140, 500)

    rounded(d, (520, 30, 880, 250), WARN_BG)
    d.text((550, 55), "2. No sistema", font=font(26, True), fill=ORANGE)
    d.text((550, 110), "Esses três valores", font=font(22), fill=TEXT)
    d.text((550, 145), "não eram gravados.", font=font(22), fill=TEXT)
    d.text((550, 180), "O dado se perdia.", font=font(22), fill=TEXT)

    draw_arrow(d, 900, 140, 980)

    rounded(d, (1000, 30, 1360, 250), (255, 236, 236))
    d.text((1030, 55), "3. Na conta", font=font(26, True), fill=(176, 52, 52))
    d.text((1030, 110), "A conta antiga ficou", font=font(22), fill=TEXT)
    d.text((1030, 145), "sem curso, RG e", font=font(22), fill=TEXT)
    d.text((1030, 180), "matrícula.", font=font(22), fill=TEXT)
    im.save(IMG / "diagrama-problemas.png")

    w, h = 1400, 280
    im = Image.new("RGB", (w, h), "white")
    d = ImageDraw.Draw(im)

    rounded(d, (40, 30, 400, 250), OK_BG)
    d.text((70, 55), "1. Agora grava", font=font(26, True), fill=GREEN)
    d.text((70, 110), "O cadastro novo", font=font(22), fill=TEXT)
    d.text((70, 145), "salva curso, RG", font=font(22), fill=TEXT)
    d.text((70, 180), "e matrícula.", font=font(22), fill=TEXT)

    draw_arrow(d, 420, 140, 500)

    rounded(d, (520, 30, 880, 250), (232, 240, 250))
    d.text((550, 55), "2. Conta antiga", font=font(26, True), fill=NAVY)
    d.text((550, 110), "O estudante entra", font=font(22), fill=TEXT)
    d.text((550, 145), "no perfil e informa", font=font(22), fill=TEXT)
    d.text((550, 180), "os três dados.", font=font(22), fill=TEXT)

    draw_arrow(d, 900, 140, 980)

    rounded(d, (1000, 30, 1360, 250), OK_BG)
    d.text((1030, 55), "3. Acesso volta", font=font(26, True), fill=GREEN)
    d.text((1030, 110), "Depois de salvar,", font=font(22), fill=TEXT)
    d.text((1030, 145), "vagas e candidaturas", font=font(22), fill=TEXT)
    d.text((1030, 180), "voltam ao normal.", font=font(22), fill=TEXT)
    im.save(IMG / "diagrama-solucao.png")

    w, h = 1400, 280
    im = Image.new("RGB", (w, h), "white")
    d = ImageDraw.Draw(im)
    rounded(d, (40, 16, 680, 264), OK_BG)
    d.text((70, 36), "Curso preenchido", font=font(26, True), fill=GREEN)
    d.text((70, 82), "Psicologia", font=font(36, True), fill=NAVY)
    d.text((70, 140), "O nome do curso está gravado.", font=font(22), fill=TEXT)
    d.text((70, 176), "Cadastro recente já mostra", font=font(22), fill=TEXT)
    d.text((70, 212), "essa informação na lista.", font=font(22), fill=TEXT)

    rounded(d, (720, 16, 1360, 264), WARN_BG)
    d.text((750, 36), "Traço na coluna Curso", font=font(26, True), fill=ORANGE)
    d.text((750, 82), "—", font=font(48, True), fill=NAVY)
    d.text((750, 140), "O nome do curso ainda não", font=font(22), fill=TEXT)
    d.text((750, 176), "está gravado. A conta continua", font=font(22), fill=TEXT)
    d.text((750, 212), "válida e não precisa ser refeita.", font=font(22), fill=TEXT)
    im.save(IMG / "diagrama-traco.png")

    w, h = 1400, 300
    im = Image.new("RGB", (w, h), "white")
    d = ImageDraw.Draw(im)
    rounded(d, (40, 16, 680, 284), OK_BG)
    d.text((70, 36), "Continua salvo", font=font(26, True), fill=GREEN)
    for i, item in enumerate(["Nome do estudante", "Telefone", "Cidade", "Nome da instituição"]):
        y = 90 + i * 44
        d.ellipse((72, y + 4, 92, y + 24), fill=GREEN)
        d.line((77, y + 14, 82, y + 20), fill="white", width=3)
        d.line((82, y + 20, 89, y + 9), fill="white", width=3)
        d.text((104, y), item, font=font(24), fill=TEXT)

    rounded(d, (720, 16, 1360, 284), WARN_BG)
    d.text((750, 36), "Ainda em branco nas contas antigas", font=font(24, True), fill=ORANGE)
    for i, item in enumerate(["Nome do curso", "RG", "Número de matrícula", "Número, CEP e estado da instituição"]):
        d.text((750, 90 + i * 44), "•  " + item, font=font(24), fill=TEXT)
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


def parte(pdf: FPDF, texto: str) -> None:
    if pdf.get_y() + 22 > pdf.h - 18:
        pdf.add_page()
    pdf.ln(2)
    pdf.set_fill_color(*NAVY)
    pdf.set_text_color(255, 255, 255)
    pdf.set_font("Arial", "B", 14)
    pdf.cell(0, 10, "  " + texto, fill=True, new_x="LMARGIN", new_y="NEXT")
    pdf.ln(4)
    pdf.set_text_color(*TEXT)


def titulo(pdf: FPDF, texto: str) -> None:
    if pdf.get_y() + 28 > pdf.h - 18:
        pdf.add_page()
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


def caixa(pdf: FPDF, texto: str, fundo=OK_BG) -> None:
    pdf.set_fill_color(*fundo)
    x = pdf.l_margin
    w = pdf.w - pdf.l_margin - pdf.r_margin
    pdf.set_font("Arial", "", 11)
    linhas = pdf.multi_cell(w - 8, 6, texto, dry_run=True, output="LINES")
    h = 8 + len(linhas) * 6
    if pdf.get_y() + h > pdf.h - 18:
        pdf.add_page()
    y = pdf.get_y()
    pdf.rect(x, y, w, h, style="F")
    pdf.set_xy(x + 4, y + 4)
    pdf.set_text_color(*TEXT)
    pdf.multi_cell(w - 8, 6, texto)
    pdf.ln(6)


def main() -> None:
    gerar_diagramas()

    pdf = ClientePDF(format="A4")
    pdf.add_font("Arial", "", str(FONT_DIR / "arial.ttf"))
    pdf.add_font("Arial", "B", str(FONT_DIR / "arialbd.ttf"))
    pdf.set_margins(14, 14, 14)
    pdf.set_auto_page_break(auto=True, margin=16)
    pdf.set_title("Cadastro de estudante: e-mail, campos e orientação")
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
    pdf.cell(0, 7, "O que houve, o que fazer, quem foi avisado e o papel do admin.")
    pdf.set_y(42)
    pdf.set_font("Arial", "", 9.5)
    pdf.set_text_color(*GRAY)
    pdf.cell(0, 6, "Eu Sou Estágio  ·  29 de dezembro de 2026  ·  Explicação para o cliente")
    pdf.ln(8)

    parte(pdf, "1. O que houve?")
    paragrafo(
        pdf,
        "O cadastro do estudante já pedia nome do curso, RG e número de matrícula. "
        "O estudante via esses campos e preenchia. Até 28/12, o sistema não gravava "
        "esses três valores. O cadastro era concluído e os dados se perdiam.",
    )
    paragrafo(
        pdf,
        "Por isso as contas antigas ficaram sem curso, RG e matrícula, mesmo quando a pessoa "
        "já tinha informado. Nome, telefone, cidade e instituição continuam salvos. "
        "A conta continua válida. Não é preciso criar outra conta.",
    )
    imagem(pdf, IMG / "diagrama-problemas.png", 182)
    paragrafo(
        pdf,
        "Na lista de estudantes, o traço na coluna Curso significa que o nome do curso "
        "ainda não está salvo. O traço não significa que a conta foi apagada.",
    )
    imagem(pdf, IMG / "print-lista.png", 148)
    legenda(
        pdf,
        "Lista de produção. O cadastro mais recente já mostra Psicologia. "
        "Os traços estão nas contas anteriores.",
    )

    pdf.add_page()
    parte(pdf, "2. O que é preciso fazer?")
    paragrafo(
        pdf,
        "O estudante entra na conta, abre o perfil em "
        "https://eusouestagio.com.br/painel/estudante/perfil, preenche nome do curso, "
        "RG e número de matrícula e salva. O RG deve ter de 6 a 12 dígitos.",
    )
    paragrafo(
        pdf,
        "Enquanto faltar algum desses três dados, o sistema só libera perfil, alteração de senha e saída. "
        "Depois de salvar, vagas e candidaturas voltam ao normal. Contas novas já nascem com os três "
        "campos preenchidos, porque o sistema agora grava esses valores.",
    )
    imagem(pdf, IMG / "diagrama-solucao.png", 182)
    caixa(
        pdf,
        "Frase para o estudante: seu e-mail é da plataforma Eu Sou Estágio. Sua conta continua válida. "
        "No cadastro antigo, curso, RG e matrícula apareciam na tela, mas não eram gravados. "
        "Entre no perfil e informe esses três dados de novo. Não é necessário criar outra conta.",
    )

    parte(pdf, "3. Todos já foram avisados?")
    paragrafo(
        pdf,
        "Quem avisa é a própria plataforma, por e-mail automático. A equipe não dispara esse aviso. "
        "O assunto é “Eu Sou Estágio — complete seu cadastro”.",
    )
    paragrafo(
        pdf,
        "O sistema foi feito para avisar, uma única vez, cada estudante com conta ativa e com "
        "curso, RG ou matrícula vazios. Empresas, moderadores e contas já completas não recebem. "
        "Quem já recebeu o e-mail não recebe de novo.",
    )
    paragrafo(
        pdf,
        "Aviso não é o mesmo que cadastro completo. O estudante pode ter recebido o e-mail e "
        "ainda não ter preenchido o perfil. O traço na lista mostra dado faltando, não falta de e-mail. "
        "Se o estudante entrar no site sem esses dados, o sistema o leva ao perfil, mesmo sem novo e-mail.",
    )

    parte(pdf, "4. E se o admin quiser atualizar sozinho?")
    paragrafo(
        pdf,
        "Pode. O administrador abre a edição do usuário no admin, preenche nome do curso, RG e "
        "número de matrícula e salva. Esses três campos aparecem nessa tela. Depois de gravados, "
        "o estudante deixa de ficar preso no perfil e volta a acessar vagas e candidaturas.",
    )
    paragrafo(
        pdf,
        "O admin só deve gravar os dados reais do estudante. Não inventar RG, curso ou matrícula. "
        "A ficha do moderador serve para consultar o cadastro. A atualização pelo admin não dispara "
        "novo e-mail e não cria outra conta.",
    )

    pdf.output(str(OUT))
    print(f"PDF gerado: {OUT} ({pdf.page_no()} página(s))")


if __name__ == "__main__":
    main()
