'use client';

import Image from 'next/image';
import { Button, ButtonColor, UIComponentSize } from '@/marketing/ui';
import HeroshotIllustration from '@/marketing/sections/home/components/Heroshot/images/heroshot-illustration.png';
import styles from './Heroshot.module.scss';

export const Heroshot = () => {
  const handleViewPlansClick = () => {
    const pricingSection = document.getElementById('pricing');
    pricingSection?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };

  return (
    <section className={styles.root}>
      <div>
        <p className={styles.badge}>
          <i className={styles.badgeType}>NEW</i>{' '}
          <span className={styles.badgeLabel}>Real-time SEO intelligence</span>
        </p>

        <div className={styles.infoWrapper}>
          <h1 className={styles.infoTitle}>Audit, research, and track every keyword from one Obalytics console.</h1>

          <p className={styles.infoDescription}>
            Obalytics centralizes enterprise site audits, keyword discovery, rank tracking, and competitor analytics in one
            workspace. Ship technical fixes faster, uncover new opportunities, and prove ROI with live performance dashboards.
          </p>

          <Button
            color={ButtonColor.White}
            size={UIComponentSize.Large}
            outerBorder
            onClick={handleViewPlansClick}
          >
            View plans
          </Button>
        </div>
      </div>

      <div className={styles.illustrationWrapper}>
        <div className={styles.illustrationFilterWrapper}>
          <div className={styles.illustrationContainer}>
            <Image
              className={styles.illustration}
              src={HeroshotIllustration}
              alt="Obalytics dashboard"
              aria-hidden={true}
              loading="lazy"
            />
          </div>
        </div>
      </div>
    </section>
  );
};

export default Heroshot;
