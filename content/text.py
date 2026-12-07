# -*- coding: utf-8 -*-
"""All the words on the Robot Café site, as imported by scripts/import_site.py.
Rewritten 2026-12-07 from the Strikingly text (kept in content/site.json) for the new focus:
shops and storefronts, makers, Airbnb hosts, hotels. After import, edit in WordPress, not here.
"""

SITE = {
    "title": "Robot Café",
    "tagline": "Custom laser cutting, engraving, CNC and 3D printing for shops, makers and hosts.",
}

# Top of the home page (page "Home"; its featured image is the background photo).
HOME = {
    "heading": "Custom laser cutting, engraving and 3D printing",
    "text": ("We help shops, makers and hosts stand out with things people can pick up: engraved signs "
             "and displays, QR code plaques, branded gifts, custom parts and one-of-a-kind pieces. "
             "From a single prototype to a full run, designed and made in our studio."),
    "button": "Get a quote",
    "button2": "See our work",
}

# Intro above the service tiles (page "Services").
SERVICES_INTRO = {
    "heading": "We ❤️ Robots",
    "text": ["Our machines at a glance. Not sure which one suits your idea? Send us a message and "
             "we'll suggest the best way to make it."],
}

# One tile each (Services in the admin menu). Order = the six photos on the old site.
SERVICES = [
    {"title": "Laser Cutting",
     "text": "Clean, precise cuts in affordable plywood or clear acrylic, or in your own material, textiles included.",
     "alt": "Laser cutting a zigzag line into plywood"},
    {"title": "Laser Engraving & Etching",
     "text": ("Put your logo, artwork or a personal message on a wide range of materials and products. "
              "Laser engraving is a fast, versatile way to brand gifts, mark parts and reproduce detailed artwork."),
     "alt": "Laser-engraved wooden bees on an engraved board"},
    {"title": "3D Printing",
     "text": ("Complex parts and one-of-a-kind gifts. We print in everyday plastics like PLA and PETG, "
              "and in high-detail resins."),
     "alt": "Detailed resin 3D print on the printer"},
    {"title": "Large Format 3D Printing",
     "text": "For really big prints, we have a really big printer.",
     "alt": "Large-format 3D printer with a printed Buddha statue"},
    {"title": "CNC Engraving",
     "text": ("When a material can't be laser-engraved, or you want the classic look of a V-cut, "
              "CNC engraving carves your design cleanly into the surface."),
     "alt": "CNC router engraving a block"},
    {"title": "CNC 2D and 3D Milling",
     "text": ("Material too thick for the laser? Our large-format router table cuts and carves it, "
              "in flat profiles or full 3D shapes."),
     "alt": "Router table cutting shapes from a thick board"},
]

# New section: who it's for (page "Ideas"; each column becomes a card).
IDEAS = {
    "heading": "Ideas for your business",
    "text": ("A few things we make for people like you. Got a display that needs some punch, or a small "
             "problem that keeps coming back? Tell us about it."),
    "columns": [
        {"title": "Shops & storefronts",
         "items": ["Signs and window displays that catch the eye",
                   "Price cards, shelf talkers and display stands",
                   "QR code plaques for reviews, menus and Wi-Fi",
                   "Branded gifts and merchandise"]},
        {"title": "Makers & crafters",
         "items": ["Tags, labels and stamps for your work",
                   "Market displays that make your table stand out",
                   "Jigs, templates and parts you can't buy",
                   "Prototypes before you commit to a run"]},
        {"title": "Airbnb & vacation hosts",
         "items": ["Welcome signs and house-rule boards",
                   "Wi-Fi and check-in QR codes",
                   "Key tags and coasters with your place's name",
                   "Little keepsakes your guests take home"]},
        {"title": "Hotels, cafés & restaurants",
         "items": ["Room numbers and door signs",
                   "Table numbers, menu boards and QR codes",
                   "Branded coasters, key tags and amenity trays",
                   "Gifts for staff and regular guests"]},
    ],
}

# Page "About"; its featured image shows beside the text.
ABOUT = {
    "heading": "About Robot Café",
    "text": [
        "Robot Café is a design studio built around digital fabrication.",
        ("We love pushing laser cutters, CNC machines and 3D printers into new territory, in consumer goods, "
         "art and design. We help clients turn ideas into real products and services, from the first sketch "
         "to the finished piece."),
        "In short: we make exceptional custom things.",
    ],
}
ABOUT_ALT = "Detailed mandala pattern engraved into a dark panel"

# Page "Contact": heading, a line of text, then the quote form.
CONTACT = {
    "heading": "Request a quote",
    "text": ("Tell us what you'd like made. Rough ideas are welcome: material, size, quantity and timing all "
             "help, and a logo or sketch helps even more."),
}

GALLERY_TEXT = "Photos from past projects."
