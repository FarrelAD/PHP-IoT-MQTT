---
name: Luminous IoT
colors:
  surface: '#f9f9fb'
  surface-dim: '#d9dadc'
  surface-bright: '#f9f9fb'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f3f3f6'
  surface-container: '#eeeef0'
  surface-container-high: '#e8e8ea'
  surface-container-highest: '#e2e2e5'
  on-surface: '#1a1c1e'
  on-surface-variant: '#3d4947'
  inverse-surface: '#2f3133'
  inverse-on-surface: '#f0f0f3'
  outline: '#6d7a77'
  outline-variant: '#bcc9c6'
  surface-tint: '#006a61'
  primary: '#00685f'
  on-primary: '#ffffff'
  primary-container: '#008378'
  on-primary-container: '#f4fffc'
  inverse-primary: '#6bd8cb'
  secondary: '#006c49'
  on-secondary: '#ffffff'
  secondary-container: '#6cf8bb'
  on-secondary-container: '#00714d'
  tertiary: '#994100'
  on-tertiary: '#ffffff'
  tertiary-container: '#c05400'
  on-tertiary-container: '#fffbff'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#89f5e7'
  primary-fixed-dim: '#6bd8cb'
  on-primary-fixed: '#00201d'
  on-primary-fixed-variant: '#005049'
  secondary-fixed: '#6ffbbe'
  secondary-fixed-dim: '#4edea3'
  on-secondary-fixed: '#002113'
  on-secondary-fixed-variant: '#005236'
  tertiary-fixed: '#ffdbca'
  tertiary-fixed-dim: '#ffb690'
  on-tertiary-fixed: '#341100'
  on-tertiary-fixed-variant: '#783200'
  background: '#f9f9fb'
  on-background: '#1a1c1e'
  surface-variant: '#e2e2e5'
typography:
  kpi-display:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '700'
    lineHeight: 32px
    letterSpacing: -0.02em
  title-md:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '600'
    lineHeight: 24px
  body-sm:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  label-xs:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '400'
    lineHeight: 18px
  label-xs-bold:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '600'
    lineHeight: 18px
  kpi-display-mobile:
    fontFamily: Inter
    fontSize: 20px
    fontWeight: '700'
    lineHeight: 28px
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  container-padding: 24px
  card-padding: 20px
  gutter: 20px
  stack-gap: 16px
  section-margin: 32px
---

## Brand & Style
The design system is centered on **Modern Minimalism** with a focus on data clarity and cognitive ease. It targets technical operators and facility managers who require long-term monitoring without visual fatigue. The aesthetic is clean, light, and airy, utilizing a 2D flat design approach enriched with subtle depth. The emotional goal is to evoke a sense of precision, calm, and effortless control over complex hardware ecosystems.

## Colors
The palette is dominated by a clean, neutral foundation to let telemetry data stand out. 

- **Primary Gradient:** A professional transition from Teal (#0D9488) to Green (#10B981) represents "Active" or "Healthy" states.
- **Alert Gradient:** A transition from Orange (#F97316) to Coral (#FF7F7F) is reserved strictly for warnings and critical telemetry thresholds.
- **Functional Neutrals:** Main text uses a deep slate (#202224) for high legibility, while secondary metadata uses a muted grey-blue (#8A92A6) to establish clear information hierarchy.

## Typography
This design system utilizes **Inter** for its systematic, neutral, and highly legible qualities at small scales—essential for dense telemetry.

- **KPIs:** Large, bold weights are used for primary metrics to ensure they are the first thing a user sees.
- **Titles:** Semi-bold 16px headers categorize card content and sections.
- **Labels:** 13px typography is used for all secondary data points, timestamps, and axis labels to maintain a clean interface despite high data density.

## Layout & Spacing
The layout follows a structured 12-column grid with a fixed-fluid hybrid approach.

- **Header:** A slim, 64px fixed-height top bar for navigation and global status.
- **Stat Summary:** A full-width horizontal row of 4-5 equally distributed cards for high-level KPIs.
- **Main Content:** A 2-column split (8-column primary area for time-series charts, 4-column side-stack for device lists or logs).
- **Responsiveness:** On tablet, the 2-column split stacks vertically. On mobile, margins reduce to 16px and the Stat Summary becomes a scrollable horizontal carousel.

## Elevation & Depth
Depth is created through "Low-contrast outlines" paired with extremely soft ambient shadows. 

- **Surface Level 0:** The main background (#F8F9FA) acts as the canvas.
- **Surface Level 1 (Cards):** Pure white (#FFFFFF) containers with a 1px border (#E9ECEF).
- **Shadow Profile:** A very diffused `0 4px 10px rgba(0,0,0,0.02)` is applied to cards to provide a subtle "lift" from the background without creating visual clutter or "heavy" UI.

## Shapes
The shape language is modern and approachable. 
- **Standard Cards:** Use a consistent 12px corner radius.
- **Large Containers:** Can scale up to 16px (rounded-lg) for outer dashboard sections.
- **Interactive Elements:** Buttons and form inputs follow the 8px (rounded-md) standard.
- **Status Indicators:** Badges and toggles utilize a fully "Pill-shaped" (999px) radius to distinguish them from structural containers.

## Components
- **Cards:** The primary unit of the UI. Must feature 20px internal padding. Title and "View More" actions should be aligned to the top edge.
- **Pill Toggles:** High-contrast backgrounds for "On" states using the Primary Gradient; light grey backgrounds for "Off" states.
- **Status Badges:** Small, pill-shaped labels. Use low-opacity fills of the Primary/Alert colors with high-opacity text for better legibility (e.g., 10% Teal background with 100% Teal text).
- **Input Fields:** 1px solid border (#E9ECEF), 8px radius. On focus, the border transitions to Teal (#0D9488) with a soft 2px outer glow.
- **Charts:** Use thin 1.5px lines for time-series data. Fill the area under the line with a 5% opacity gradient of the line color to give the data "weight" without obscuring the grid lines.
- **Lists:** Clean rows with 12px vertical padding, separated by 1px horizontal dividers (#E9ECEF).