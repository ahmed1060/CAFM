# Tameer Backend – PowerPoint Presentation

This folder contains presentation-ready content to build a PowerPoint deck covering backend modules, entity relationships, corrective work order workflow, and PPM / Open PPM.

## Contents

| File | Purpose |
|------|--------|
| [index.html](index.html) | **Present in browser:** Full deck with all workflow diagrams embedded (open in browser or serve via PHP). |
| [slides-outline.md](slides-outline.md) | Slide-by-slide outline: titles, bullets, optional speaker notes |
| [diagrams/01-entity-relations.mmd](diagrams/01-entity-relations.mmd) | Mermaid ER diagram: main entities and relations |
| [diagrams/02-corrective-wo-workflow.mmd](diagrams/02-corrective-wo-workflow.mmd) | Corrective work order status lifecycle workflow |
| [diagrams/03-ppm-open-ppm-flow.mmd](diagrams/03-ppm-open-ppm-flow.mmd) | PPM plan → work order generation → Open PPM |
| [diagrams/04-modules-architecture.mmd](diagrams/04-modules-architecture.mmd) | Backend modules architecture workflow |
| [diagrams/05-sla-workflow.mmd](diagrams/05-sla-workflow.mmd) | SLA set at creation and on hold/resume workflow |
| [diagrams/06-corrective-wo-data.mmd](diagrams/06-corrective-wo-data.mmd) | Corrective WO data structure workflow |
| [diagrams/07-ppm-model-workflow.mmd](diagrams/07-ppm-model-workflow.mmd) | PPM plan structure and execution workflow |
| [diagrams/08-open-ppm-api-workflow.mmd](diagrams/08-open-ppm-api-workflow.mmd) | Open PPM API list / show / stats workflow |

## Slide order and where diagrams go

| Slide # | Title | Diagram to insert |
|--------|--------|--------------------|
| 1 | Tameer Backend – Modules & Workflows | — |
| 2 | Main backend modules | — |
| 3 | Entity relationship overview | **01-entity-relations** (export as PNG/SVG) |
| 4 | Corrective work order lifecycle | **02-corrective-wo-workflow** |
| 5 | SLA (response & resolution) | — |
| 6 | Corrective WO: main fields and related data | — |
| 7 | PPM (preventive) model | — |
| 8 | How PPM becomes "Open PPM" | **03-ppm-open-ppm-flow** |
| 9 | Open PPM API and presentation | — |

## How to build the deck

### Option A – Manual (PowerPoint)

1. Open PowerPoint and create 9 slides.
2. For each slide, copy the title and bullets from [slides-outline.md](slides-outline.md).
3. Export each `.mmd` file to an image:
   - [Mermaid Live Editor](https://mermaid.live): paste contents → Export as PNG or SVG.
   - Or VS Code with a Mermaid extension (e.g. "Mermaid Preview").
   - Or CLI: `npx @mermaid-js/mermaid-cli mmdc -i diagrams/01-entity-relations.mmd -o 01-entity-relations.png`.
4. Insert the exported images on slides 3, 4, and 8 as indicated in the table above.

### Option B – Marp

1. Adapt `slides-outline.md` to Marp Markdown (e.g. `---` slide separators, `![diagram](path)` for images).
2. Export diagrams to PNG/SVG and reference them in the Marp file.
3. Use Marp CLI or VS Code Marp extension to export to PDF or PPTX.

### Option C – Pandoc

1. Use the outline as source; export diagrams to images.
2. Run Pandoc with a pptx or beamer template to generate a first version.
3. Add the diagram images to the resulting deck.

## Reference

- Corrective work order SLA and fields: [../Corrective-Work-Order-SLA-and-Fields.md](../Corrective-Work-Order-SLA-and-Fields.md)
