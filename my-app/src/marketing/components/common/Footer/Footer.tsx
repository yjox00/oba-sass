import { useMemo, ReactElement, SVGProps } from "react";
import Link from "next/link";
import Image from "next/image";
import clsx from "clsx";
import { ROUTES } from "@/marketing/constants";
import TwitterIcon from "@/marketing/components/common/Footer/twitter-icon.svg";
import YoutubeIcon from "@/marketing/components/common/Footer/youtube-icon.svg";
import InstagramIcon from "@/marketing/components/common/Footer/instagram-icon.svg";
import styles from "./Footer.module.scss";

type SocialLink = {
  label: string;
  Icon: (props: SVGProps<SVGSVGElement>) => ReactElement;
  href: string;
};

type FooterProps = {
  className?: string;
};

const quickLinks: { label: string; href: string }[] = [
  { label: "Pricing", href: ROUTES.PRICING_SECTION },
  { label: "Docs", href: ROUTES.DOCS },
  { label: "Blog", href: ROUTES.BLOG },
  { label: "Contact", href: ROUTES.CONTACT },
  { label: "Privacy", href: ROUTES.PRIVACY },
  { label: "Terms", href: ROUTES.TERMS },
  { label: "Cookies", href: ROUTES.COOKIES },
];

export const Footer = ({ className }: FooterProps) => {
  const socialLinks: SocialLink[] = useMemo(
    () => [
      {
        label: "Twitter",
        Icon: TwitterIcon,
        href: "https://twitter.com/",
      },
      {
        label: "Instagram",
        Icon: InstagramIcon,
        href: "https://www.instagram.com/",
      },
      {
        label: "Youtube",
        Icon: YoutubeIcon,
        href: "https://www.youtube.com/",
      },
    ],
    []
  );

  const currentYear = new Date().getFullYear();

  return (
    <footer className={clsx(styles.root, className)}>
      <div className={styles.brand}>
        <div className={styles.brandMark}>
          <Image
            src="/logo.png"
            alt="Obalytics logo"
            width={44}
            height={44}
            className={styles.brandMarkImage}
            priority
          />
        </div>
        <div>
          <p className={styles.brandName}>Obalytics</p>
          <p className={styles.brandTagline}>SEO intelligence for ambitious teams</p>
        </div>
      </div>

      <ul className={styles.quickLinks}>
        {quickLinks.map(({ label, href }) => (
          <li key={label}>
            <Link
              className={styles.quickLink}
              href={href}
              title={`Go to "${label}" page`}
              aria-label={`Go to "${label}" page`}
            >
              {label}
            </Link>
          </li>
        ))}
      </ul>

      <div className={styles.contactInfo}>
        <p>Obalytics Inc.</p>
        <p>228 Park Ave S, Suite 79234, New York, NY 10003</p>
        <a className={styles.contactLink} href="tel:+12125550128">
          +1 (212) 555-0128
        </a>
      </div>

      <ul className={styles.socialLinksList}>
        {socialLinks.map(({ label, Icon, href }) => (
          <li key={label}>
            <Link
              className={styles.socialLinksListItem}
              href={href}
              title={`Visit our page on ${label}`}
              aria-label={`Visit our page on ${label}`}
              target="_blank"
              rel="noopener noreferrer"
            >
              <Icon
                className={styles.socialLinksListItemIcon}
                viewBox="0 0 24 25"
                aria-hidden={true}
              />
            </Link>
          </li>
        ))}
      </ul>

      <p className={styles.copy}>© {currentYear} Obalytics. All rights reserved.</p>
    </footer>
  );
};

export default Footer;
