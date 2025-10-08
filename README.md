# Arkstone Report Summarizer (PHP)

## Overview
A simple PHP tool that reads microbiology CSV reports and summarizes resistant/susceptible antibiotics for each organism.

## Run
1. Place these files in a folder.
2. Run:
   ```bash
   php -S localhost:8000
   ```
3. Open http://localhost:8000 and upload sample_report.csv

## Demo Output
- E. coli — resistant: Amoxicillin, Ciprofloxacin
- Klebsiella pneumoniae — resistant: Ceftriaxone
- Staphylococcus aureus — resistant: Oxacillin

## Time Log (2-hour build)
- 0:00–0:20 — Plan + setup
- 0:20–1:20 — PHP logic + CSV parser
- 1:20–1:50 — UI + testing
- 1:50–2:00 — README + packaging
