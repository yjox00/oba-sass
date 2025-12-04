import { TrialSignupForm } from "@/marketing/sections/home/components/TrialSignup/components";
import styles from "./TrialSignup.module.scss";

export const TrialSignup = () => {
  return (
    <section className={styles.root} id="contact">
      <span className={styles.badge}>Secure onboarding</span>
      <h2 className={styles.title}>
        Ready to connect Obalytics to your SEO stack?
      </h2>

      <p className={styles.description}>
        Drop your work email and {`we'll`} share onboarding resources, release notes, and personalized migration support.
      </p>

      <div className={styles.formWrapper}>
        <TrialSignupForm />
      </div>

      <p className={styles.notice}>
        Paying customers get priority responses. You can unsubscribe from updates at any time.
      </p>
    </section>
  );
};

export default TrialSignup;
