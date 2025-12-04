import type { Config } from "tailwindcss";

const config: Config = {
  content: [
    "./src/app/**/*.{js,ts,jsx,tsx,mdx}",
    "./src/components/**/*.{js,ts,jsx,tsx,mdx}",
    "./src/marketing/**/*.{js,ts,jsx,tsx,mdx,scss}",
  ],
  theme: {
    container: {
      center: true,
      padding: "1.5rem",
      screens: {
        "2xl": "1280px",
      },
    },
    extend: {
      screens: {
        tablet: "810px",
        desktop: "1200px",
      },
      colors: {
        brand: {
          100: "#d9d9d9",
          200: "#b372cf",
          300: "#8c45ff",
          400: "#9855ff",
          500: "#56299d",
          600: "#622a9a",
          700: "#361764",
          800: "#020103",
          900: "#010002",
        },
        background: "hsl(var(--background))",
        foreground: "hsl(var(--foreground))",
        card: "hsl(var(--card))",
        "card-foreground": "hsl(var(--card-foreground))",
        popover: "hsl(var(--popover))",
        "popover-foreground": "hsl(var(--popover-foreground))",
        primary: "hsl(var(--primary))",
        "primary-foreground": "hsl(var(--primary-foreground))",
        secondary: "hsl(var(--secondary))",
        "secondary-foreground": "hsl(var(--secondary-foreground))",
        muted: "hsl(var(--muted))",
        "muted-foreground": "hsl(var(--muted-foreground))",
        accent: "hsl(var(--accent))",
        "accent-foreground": "hsl(var(--accent-foreground))",
        destructive: "hsl(var(--destructive))",
        "destructive-foreground": "hsl(var(--destructive-foreground))",
        border: "hsl(var(--border))",
        input: "hsl(var(--input))",
        ring: "hsl(var(--ring))",
      },
      borderRadius: {
        lg: "12px",
        md: "10px",
        sm: "8px",
      },
      fontFamily: {
        inter: ["Inter Variable", "sans-serif"],
        manrope: ["Manrope Variable", "sans-serif"],
      },
      boxShadow: {
        innerWhiteLg: "inset 0 0 6px 3px rgb(255 255 255 / 25%)",
        outerVioletLg: "0 10px 15px -3px #56299d, 0 4px 6px -4px #56299d",
        innerWhiteOuterVioletLg:
          "inset 0 0 6px 3px rgb(255 255 255 / 25%), 0 10px 15px -3px #56299d, 0 4px 6px -4px #56299d",
      },
    },
  },
  plugins: [],
};

export default config;
