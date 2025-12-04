// Components
import {
  Heroshot,
  Companies,
  Bento,
  Features,
  Clients,
  Pricing,
  FAQ,
  TrialSignup
} from '@/marketing/sections/home/components';
// Styles
import styles from './HomePage.module.scss';

export default function Home() {
  return (
    <div className={styles.root}>
      <Heroshot />
      <Companies />
      <Bento />
      <Features />
      <Clients />
      <Pricing />
      <FAQ />
      <TrialSignup />
    </div>
  );
}
