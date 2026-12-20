#!/usr/bin/env python3
"""
Drively — Chen-notation ERD for the final report.

Notation follows Lecture 6 / Figure 3.15:
  * entity              = rectangle
  * relationship        = diamond
  * attribute           = oval
  * key attribute       = underlined oval
  * cardinality         = (min, max) on the connecting line
  * repeated entity     = shown again in Part B, marked as shared
  * weak entity         = double rectangle (not used: every table has a surrogate key)
  * multivalued attr    = double oval (not used)
  * derived attr        = dashed oval (not used)

Two landscape panels are used because a single A4 page would make an
eleven-entity Chen diagram unreadable. Both panels use the same notation.

Run: python3 report/make_chen_erd.py
"""
from __future__ import annotations

import os
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

BASE = Path(__file__).resolve().parent
FONT = BASE / "assets" / "fonts"

W, H = 1800, 1273
S = 2  # supersampling

INK = (27, 26, 23)
MUTED = (95, 90, 82)
ENTITY_FILL = (243, 234, 220)
DIAMOND_FILL = (246, 215, 202)
OVAL_FILL = (255, 255, 255)
PAPER = (255, 255, 255)

SORA_600 = FONT / "sora-600.ttf"
SORA_700 = FONT / "sora-700.ttf"
SORA_500 = FONT / "sora-500.ttf"
SERIF_400 = FONT / "source-serif-4-400.ttf"
SERIF_400I = FONT / "source-serif-4-400i.ttf"
MONO_400 = FONT / "dm-mono-400.ttf"


def fnt(path: Path, size: int):
    return ImageFont.truetype(str(path), int(size * S))


class Chen:
    def __init__(self):
        self.img = Image.new("RGB", (W * S, H * S), PAPER)
        self.d = ImageDraw.Draw(self.img)
        self.lines: list[tuple[list[tuple[float, float]], int]] = []
        self.shapes: list[tuple] = []
        self.labels: list[tuple] = []
        self.entity_boxes: dict[str, tuple[float, float, float, float]] = {}
        self.oval_boxes: dict[str, tuple[float, float, float, float]] = {}

    # ---- coordinates -----------------------------------------------------
    @staticmethod
    def _p(x, y):
        return (x * S, y * S)

    # ---- geometry helpers ------------------------------------------------
    def line(self, points, width=2.2, halo=True):
        self.lines.append(([(float(x), float(y)) for x, y in points], width))

    def entity(self, ident, x, y, w, h, label):
        self.entity_boxes[ident] = (x, y, w, h)
        self.shapes.append(("entity", ident, x, y, w, h, label))

    def diamond(self, ident, cx, cy, w, h, label, two_line=False):
        self.shapes.append(("diamond", ident, cx, cy, w, h, label, two_line))

    def oval(self, ident, cx, cy, w, h, label, key=False):
        self.oval_boxes[ident] = (cx, cy, w, h)
        self.shapes.append(("oval", ident, cx, cy, w, h, label, key))

    def attr(self, entity_id, oval_id):
        """Connect an attribute oval to the point where the line from the
        entity centre to the oval centre meets the entity boundary.

        This spreads the fan of connectors evenly around the rectangle, so
        attributes stacked on one side never collapse onto the same corner.
        """
        ex, ey, ew, eh = self.entity_boxes[entity_id]
        ox, oy, ow, oh = self.oval_boxes[oval_id]
        cx, cy = ex + ew / 2, ey + eh / 2
        dx, dy = ox - cx, oy - cy
        if dx == 0 and dy == 0:
            px, py = cx, ey
        elif abs(dx) * eh >= abs(dy) * ew:
            px = ex if dx < 0 else ex + ew
            py = cy + dy * (abs(cx - px) / abs(dx))
        else:
            py = ey if dy < 0 else ey + eh
            px = cx + dx * (abs(cy - py) / abs(dy))
        self.line([(ox, oy), (px, py)])

    def cardinality(self, x, y, text, anchor="mm"):
        self.labels.append(("card", x, y, text, anchor))

    def role(self, x, y, text, anchor="mm"):
        self.labels.append(("role", x, y, text, anchor))

    def note(self, x, y, text, anchor="lm", size=15, color=MUTED):
        self.labels.append(("note", x, y, text, anchor, size, color))

    # ---- render ----------------------------------------------------------
    def _text_fit(self, text, font_path, size, max_w, min_size=10):
        while size > min_size:
            f = fnt(font_path, size)
            box = self.d.textbbox((0, 0), text, font=f)
            if (box[2] - box[0]) <= max_w:
                return f
            size -= 1
        return fnt(font_path, min_size)

    def render(self, out_png: Path, title: str, subtitle: str, legend_at, legend_w=392):
        # connectors first, so shape fills clip their ends
        for pts, width in self.lines:
            xy = [self._p(x, y) for x, y in pts]
            if len(xy) == 2:
                self.d.line([xy[0], xy[1]], fill=PAPER, width=int((width + 5) * S))
            else:
                self.d.line(xy, fill=PAPER, width=int((width + 5) * S), joint="curve")
            self.d.line(xy, fill=INK, width=int(width * S), joint="curve")

        # shapes
        for shape in self.shapes:
            kind = shape[0]
            if kind == "entity":
                _, ident, x, y, w, h, label = shape
                box = [self._p(x, y), self._p(x + w, y + h)]
                self.d.rectangle(box, fill=ENTITY_FILL, outline=INK, width=int(2.4 * S))
                f = self._text_fit(label, SORA_700, 25, (w - 18) * S)
                bb = self.d.textbbox((0, 0), label, font=f)
                tw, th = bb[2] - bb[0], bb[3] - bb[1]
                self.d.text(((x + w / 2) * S - tw / 2, (y + h / 2) * S - th / 2 - bb[1]),
                            label, font=f, fill=INK)
            elif kind == "diamond":
                _, ident, cx, cy, w, h, label, two_line = shape
                pts = [
                    self._p(cx, cy - h / 2),
                    self._p(cx + w / 2, cy),
                    self._p(cx, cy + h / 2),
                    self._p(cx - w / 2, cy),
                ]
                self.d.polygon(pts, fill=DIAMOND_FILL, outline=INK, width=int(2.2 * S))
                if two_line and " " in label:
                    a, b = label.split(" ", 1)
                    f = self._text_fit(max(a, b, key=len), SORA_600, 19, (w - 24) * S, 11)
                    bb = self.d.textbbox((0, 0), a, font=f)
                    th = bb[3] - bb[1]
                    self.d.text((cx * S, (cy - 12) * S), a, font=f, fill=INK, anchor="mm")
                    self.d.text((cx * S, (cy + 12) * S), b, font=f, fill=INK, anchor="mm")
                else:
                    f = self._text_fit(label, SORA_600, 20, (w - 26) * S, 10)
                    self.d.text((cx * S, cy * S), label, font=f, fill=INK, anchor="mm")
            elif kind == "oval":
                _, ident, cx, cy, w, h, label, key = shape
                box = [self._p(cx - w / 2, cy - h / 2), self._p(cx + w / 2, cy + h / 2)]
                self.d.ellipse(box, fill=OVAL_FILL, outline=INK, width=int(1.8 * S))
                f = self._text_fit(label, SORA_500, 18, (w - 28) * S, 10)
                bb = self.d.textbbox((0, 0), label, font=f)
                tw, th = bb[2] - bb[0], bb[3] - bb[1]
                tx = cx * S - tw / 2
                ty = cy * S - th / 2 - bb[1]
                self.d.text((tx, ty), label, font=f, fill=INK)
                if key:
                    uy = ty + th + bb[1] + 4 * S
                    self.d.line([(tx + 2 * S, uy), (tx + tw - 2 * S, uy)],
                                fill=INK, width=int(1.6 * S))

        # title and legend
        f_title = fnt(SORA_700, 20)
        f_sub = fnt(SERIF_400I, 15)
        self.d.text((40 * S, 24 * S), title, font=f_title, fill=INK)
        self.d.text((40 * S, 54 * S), subtitle, font=f_sub, fill=MUTED)

        lx, ly = legend_at
        box_w, box_h = legend_w, 116
        self.d.rounded_rectangle(
            [self._p(lx, ly), self._p(lx + box_w, ly + box_h)],
            radius=10 * S, fill=(250, 247, 241), outline=(214, 206, 193), width=int(1.2 * S),
        )
        f_leg = fnt(SORA_500, 14)
        self.d.text(((lx + 16) * S, (ly + 13) * S), "CHEN NOTATION", font=fnt(SORA_700, 12), fill=MUTED)
        # entity
        self.d.rectangle([self._p(lx + 16, ly + 34), self._p(lx + 60, ly + 58)],
                         fill=ENTITY_FILL, outline=INK, width=int(1.4 * S))
        self.d.text(((lx + 70) * S, (ly + 46) * S), "entity", font=f_leg, fill=INK, anchor="lm")
        # relationship
        pts = [self._p(lx + 168, ly + 32), self._p(lx + 196, ly + 46),
               self._p(lx + 168, ly + 60), self._p(lx + 140, ly + 46)]
        self.d.polygon(pts, fill=DIAMOND_FILL, outline=INK, width=int(1.3 * S))
        self.d.text(((lx + 204) * S, (ly + 46) * S), "relationship", font=f_leg, fill=INK, anchor="lm")
        # attribute
        self.d.ellipse([self._p(lx + 16, ly + 72), self._p(lx + 66, ly + 96)],
                       fill=OVAL_FILL, outline=INK, width=int(1.2 * S))
        self.d.text(((lx + 76) * S, (ly + 84) * S), "attribute", font=f_leg, fill=INK, anchor="lm")
        # key
        self.d.ellipse([self._p(lx + 168, ly + 72), self._p(lx + 218, ly + 96)],
                       fill=OVAL_FILL, outline=INK, width=int(1.2 * S))
        self.d.text(((lx + 182) * S, (ly + 84) * S), "id", font=fnt(SORA_500, 13), fill=INK)
        self.d.line([self._p(lx + 181, ly + 91), self._p(lx + 205, ly + 91)],
                    fill=INK, width=int(1.4 * S))
        self.d.text(((lx + 228) * S, (ly + 84) * S), "key attribute", font=f_leg, fill=INK, anchor="lm")
        self.d.text(((lx + 16) * S, (ly + 104) * S), "(min, max) cardinalities; key attributes underlined.",
                    font=fnt(SERIF_400I, 12), fill=MUTED)

        # labels last
        for lab in self.labels:
            kind = lab[0]
            if kind == "card":
                _, x, y, text, anchor = lab
                f = fnt(MONO_400, 15)
                bb = self.d.textbbox((0, 0), text, font=f, anchor=anchor)
                pad = 3 * S
                self.d.rounded_rectangle(
                    [bb[0] - pad, bb[1] - pad, bb[2] + pad, bb[3] + pad],
                    radius=4 * S, fill=(255, 255, 255),
                )
                self.d.text((x * S, y * S), text, font=f, fill=INK, anchor=anchor)
            elif kind == "role":
                _, x, y, text, anchor = lab
                f = fnt(SERIF_400I, 15)
                bb = self.d.textbbox((0, 0), text, font=f, anchor=anchor)
                pad = 3 * S
                self.d.rectangle(
                    [bb[0] - pad, bb[1] - pad, bb[2] + pad, bb[3] + pad],
                    fill=(255, 255, 255),
                )
                self.d.text((x * S, y * S), text, font=f, fill=(70, 63, 55), anchor=anchor)
            elif kind == "note":
                _, x, y, text, anchor, size, color = lab
                self.d.text((x * S, y * S), text, font=fnt(SERIF_400I, size), fill=color, anchor=anchor)

        self.img = self.img.resize((W, H), Image.LANCZOS)
        self.img.save(out_png)
        print(f"wrote {out_png} ({self.img.width}×{self.img.height})")


def panel_a() -> Chen:
    c = Chen()

    # entities
    c.entity("Customer", 170, 600, 190, 70, "CUSTOMER")
    c.entity("Reservation", 760, 600, 220, 70, "RESERVATION")
    c.entity("Car", 1430, 600, 190, 70, "CAR")
    c.entity("CarModel", 1470, 280, 200, 70, "CAR MODEL")
    c.entity("Office", 760, 1040, 190, 70, "OFFICE")
    c.entity("ReservationStatus", 760, 160, 220, 70, "RESERVATION STATUS")
    c.entity("Payment", 1320, 980, 190, 70, "PAYMENT")

    # relationship diamonds
    c.diamond("MAKES", 535, 635, 150, 90, "MAKES")
    c.diamond("BOOKED", 1210, 635, 180, 90, "BOOKED AS", two_line=True)
    c.diamond("CLASSIFIES", 650, 410, 190, 90, "CLASSIFIES")
    c.diamond("PICKUP", 650, 860, 170, 90, "PICKUP AT", two_line=True)
    c.diamond("RETURN", 1010, 860, 170, 90, "RETURN TO", two_line=True)
    c.diamond("PAID", 1200, 760, 150, 90, "PAID BY", two_line=True)
    c.diamond("HAS", 1555, 460, 140, 90, "HAS")

    # connector paths (drawn under the shapes)
    c.line([(265, 635), (870, 635)])
    c.line([(980, 635), (1525, 635)])
    c.line([(870, 230), (650, 410), (810, 600)])
    c.line([(790, 1040), (650, 860), (800, 670)])
    c.line([(920, 1040), (1010, 860), (940, 670)])
    c.line([(980, 660), (1200, 760), (1415, 1015)])
    c.line([(1570, 350), (1570, 600)])

    # attributes — Customer
    c.oval("CustomerID", 90, 465, 160, 48, "CustomerID", key=True)
    c.oval("FirstName", 80, 530, 140, 46, "FirstName")
    c.oval("LastName", 80, 586, 140, 46, "LastName")
    c.oval("Email", 80, 665, 140, 46, "Email")
    c.oval("LicenseNumber", 110, 726, 170, 46, "LicenseNumber")
    c.oval("LicenseExpiry", 300, 800, 180, 46, "LicenseExpiry")
    for ident in ("CustomerID", "FirstName", "LastName", "Email", "LicenseNumber", "LicenseExpiry"):
        c.attr("Customer", ident)

    # attributes — Reservation
    c.oval("ReservationID", 520, 500, 170, 48, "ReservationID", key=True)
    c.oval("PickupDateTime", 870, 470, 180, 46, "PickupDateTime")
    c.oval("ReturnDateTime", 1060, 470, 180, 46, "ReturnDateTime")
    c.oval("TotalAmount", 870, 730, 150, 46, "TotalAmount")
    for ident in ("ReservationID", "PickupDateTime", "ReturnDateTime", "TotalAmount"):
        c.attr("Reservation", ident)

    # attributes — Car
    c.oval("CarID", 1370, 490, 150, 48, "CarID", key=True)
    c.oval("PlateID", 1310, 560, 150, 46, "PlateID")
    c.oval("ProductionYear", 1715, 575, 160, 46, "ProductionYear")
    c.oval("Color", 1700, 690, 110, 46, "Color")
    for ident in ("CarID", "PlateID", "ProductionYear", "Color"):
        c.attr("Car", ident)

    # attributes — CarModel
    c.oval("ModelID", 1450, 120, 150, 48, "ModelID", key=True)
    c.oval("Manufacturer", 1620, 110, 170, 46, "Manufacturer")
    c.oval("ModelName", 1450, 190, 160, 46, "ModelName")
    c.oval("DailyRate", 1725, 190, 140, 46, "DailyRate")
    for ident in ("ModelID", "Manufacturer", "ModelName", "DailyRate"):
        c.attr("CarModel", ident)

    # attributes — Office
    c.oval("OfficeID", 650, 1160, 150, 48, "OfficeID", key=True)
    c.oval("OfficeName", 850, 1200, 170, 46, "OfficeName")
    c.oval("City", 1020, 1160, 120, 46, "City")
    c.oval("Phone", 1020, 1095, 130, 46, "Phone")
    for ident in ("OfficeID", "OfficeName", "City", "Phone"):
        c.attr("Office", ident)

    # attributes — ReservationStatus
    c.oval("StatusCode", 1080, 80, 150, 48, "StatusCode", key=True)
    c.oval("StatusName", 1250, 80, 160, 46, "StatusName")
    for ident in ("StatusCode", "StatusName"):
        c.attr("ReservationStatus", ident)

    # attributes — Payment
    c.oval("PaymentID", 1600, 920, 150, 48, "PaymentID", key=True)
    c.oval("PaymentDate", 1620, 980, 160, 46, "PaymentDate")
    c.oval("Amount", 1620, 1040, 120, 46, "Amount")
    c.oval("PaymentMethod", 1600, 1100, 170, 46, "PaymentMethod")
    for ident in ("PaymentID", "PaymentDate", "Amount", "PaymentMethod"):
        c.attr("Payment", ident)

    # cardinalities
    c.cardinality(390, 612, "(0,N)")
    c.cardinality(710, 612, "(1,1)")
    c.cardinality(1025, 612, "(1,1)")
    c.cardinality(1385, 612, "(0,N)")
    c.cardinality(900, 270, "(0,N)")
    c.cardinality(850, 558, "(1,1)")
    c.cardinality(690, 1010, "(0,N)")
    c.cardinality(735, 705, "(1,1)")
    c.cardinality(1005, 982, "(0,N)")
    c.cardinality(985, 700, "(1,1)")
    c.cardinality(1075, 735, "(0,N)")
    c.cardinality(1290, 925, "(1,1)")
    c.cardinality(1610, 380, "(0,N)")
    c.cardinality(1605, 530, "(1,1)")
    c.role(620, 750, "PickupOffice")
    c.role(915, 780, "ReturnOffice")

    return c


def panel_b() -> Chen:
    c = Chen()

    c.entity("Car", 720, 600, 190, 70, "CAR")
    c.entity("CarModel", 420, 220, 200, 70, "CAR MODEL")
    c.entity("Office", 720, 1040, 190, 70, "OFFICE")
    c.entity("Staff", 250, 1040, 190, 70, "STAFF")
    c.entity("CarStatus", 1260, 220, 190, 70, "CAR STATUS")
    c.entity("CarStatusLog", 1260, 620, 210, 70, "CAR STATUS LOG")
    c.entity("Maintenance", 1260, 980, 210, 70, "MAINTENANCE")

    c.diamond("HAS", 600, 415, 150, 90, "HAS")
    c.diamond("HOMES", 815, 835, 160, 90, "HOME OFFICE", two_line=True)
    c.diamond("CURRENT", 1010, 415, 160, 90, "CURRENT", two_line=False)
    c.diamond("LOGS", 1040, 655, 150, 90, "LOGS")
    c.diamond("RECORDED", 1365, 430, 190, 90, "RECORDED AS", two_line=True)
    c.diamond("UNDERGOES", 1040, 865, 170, 90, "UNDERGOES")
    c.diamond("HOSTS", 1000, 995, 150, 90, "HOSTS")
    c.diamond("WORKS", 580, 1075, 160, 90, "WORKS AT", two_line=True)

    c.line([(520, 290), (600, 415), (775, 600)])
    c.line([(815, 670), (815, 1040)])
    c.line([(910, 620), (1010, 415), (1310, 290)])
    c.line([(910, 655), (1260, 655)])
    c.line([(1355, 290), (1365, 620)])
    c.line([(880, 670), (1040, 865), (1260, 1005)])
    c.line([(910, 1075), (1000, 995), (1260, 1015)])
    c.line([(440, 1075), (720, 1075)])

    # attributes — Car
    c.oval("CarID", 580, 500, 150, 48, "CarID", key=True)
    c.oval("PlateID", 580, 565, 150, 46, "PlateID")
    c.oval("ImagePath", 445, 635, 165, 46, "ImagePath")
    c.oval("CurrentOdometer", 600, 690, 175, 46, "CurrentOdometer")
    c.oval("Color", 600, 755, 120, 46, "Color")
    for ident in ("CarID", "PlateID", "ImagePath", "CurrentOdometer", "Color"):
        c.attr("Car", ident)

    # attributes — CarModel
    c.oval("ModelID", 360, 100, 150, 48, "ModelID", key=True)
    c.oval("Manufacturer", 560, 100, 170, 46, "Manufacturer")
    c.oval("ModelName", 360, 330, 160, 46, "ModelName")
    c.oval("DailyRate", 690, 250, 140, 46, "DailyRate")
    for ident in ("ModelID", "Manufacturer", "ModelName", "DailyRate"):
        c.attr("CarModel", ident)

    # attributes — Office
    c.oval("OfficeID", 650, 1160, 150, 48, "OfficeID", key=True)
    c.oval("OfficeName", 850, 1200, 170, 46, "OfficeName")
    c.oval("City", 1010, 1160, 120, 46, "City")
    c.oval("Phone", 1010, 1090, 130, 46, "Phone")
    for ident in ("OfficeID", "OfficeName", "City", "Phone"):
        c.attr("Office", ident)

    # attributes — Staff
    c.oval("StaffID", 140, 1160, 150, 48, "StaffID", key=True)
    c.oval("FullName", 300, 1200, 150, 46, "FullName")
    c.oval("Email", 100, 1100, 130, 46, "Email")
    c.oval("Role", 100, 1040, 120, 46, "Role")
    for ident in ("StaffID", "FullName", "Email", "Role"):
        c.attr("Staff", ident)

    # attributes — CarStatus
    c.oval("StatusCode", 1200, 110, 150, 48, "StatusCode", key=True)
    c.oval("StatusName", 1400, 110, 160, 46, "StatusName")
    for ident in ("StatusCode", "StatusName"):
        c.attr("CarStatus", ident)

    # attributes — CarStatusLog
    c.oval("LogID", 1550, 570, 150, 48, "LogID", key=True)
    c.oval("ChangedAt", 1580, 630, 150, 46, "ChangedAt")
    c.oval("ChangedBy", 1580, 690, 160, 46, "ChangedBy")
    c.oval("Reason", 1550, 750, 140, 46, "Reason")
    for ident in ("LogID", "ChangedAt", "ChangedBy", "Reason"):
        c.attr("CarStatusLog", ident)

    # attributes — Maintenance
    c.oval("MaintenanceID", 1550, 930, 170, 48, "MaintenanceID", key=True)
    c.oval("StartDate", 1580, 990, 145, 46, "StartDate")
    c.oval("EndDate", 1580, 1050, 145, 46, "EndDate")
    c.oval("Description", 1550, 1110, 160, 46, "Description")
    c.oval("Cost", 1400, 1160, 120, 46, "Cost")
    for ident in ("MaintenanceID", "StartDate", "EndDate", "Description", "Cost"):
        c.attr("Maintenance", ident)

    # cardinalities
    c.cardinality(610, 345, "(0,N)")
    c.cardinality(760, 552, "(1,1)")
    c.cardinality(775, 725, "(1,1)")
    c.cardinality(775, 965, "(0,N)")
    c.cardinality(982, 570, "(1,1)")
    c.cardinality(1110, 325, "(0,N)")
    c.cardinality(955, 625, "(0,N)")
    c.cardinality(1180, 625, "(1,1)")
    c.cardinality(1320, 325, "(0,N)")
    c.cardinality(1320, 575, "(1,1)")
    c.cardinality(995, 760, "(0,N)")
    c.cardinality(1180, 900, "(1,1)")
    c.cardinality(915, 1015, "(0,N)")
    c.cardinality(1130, 1060, "(1,1)")
    c.cardinality(505, 1050, "(1,1)")   # Staff side: each staff member works at one office
    c.cardinality(680, 1050, "(0,N)")   # Office side: one office employs zero or many staff

    return c


def main():
    out_a = BASE / "screens" / "erd-core.png"
    out_b = BASE / "screens" / "erd-fleet.png"
    out_a.parent.mkdir(parents=True, exist_ok=True)
    panel_a().render(
        out_a,
        "PART A · RESERVATIONS, CUSTOMERS AND PAYMENTS",
        "Chen notation · principal attributes · the shared Car, CarModel and Office entities continue in Part B",
        (40, 1110),
    )
    panel_b().render(
        out_b,
        "PART B · FLEET, STAFF AND STATUS HISTORY",
        "Chen notation · shared entities repeated from Part A · HomeOffice completes the Car–Office relationship",
        (1455, 160),
        legend_w=330,
    )
    # keep the old filenames harmless: a combined reference is not used by the report
    print("done")


if __name__ == "__main__":
    main()
