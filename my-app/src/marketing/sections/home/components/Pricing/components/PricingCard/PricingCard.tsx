import clsx from 'clsx';
import { Button, ButtonColor, UIComponentSize } from '@/marketing/ui';
import CheckIcon from '@/marketing/sections/home/components/Pricing/components/PricingCard/images/check.svg';
import styles from './PricingCard.module.scss';

export enum PricingCardPayType {
  Monthly = 'monthly',
  Annual = 'annual',
}

export type PricingCardData = {
  id: string;
  label: string;
  price: {
    [PricingCardPayType.Monthly]: number;
    [PricingCardPayType.Annual]: number;
  };
  options: string[];
  priceLabel?: string;
  ctaLabel?: string;
  currency?: string;
};

type PricingCardProps = {
  data: PricingCardData;
  isActive: boolean;
  payType: PricingCardPayType;
  onCtaClick: () => void;
  className?: string;
};

const formatPrice = (currency: string | undefined, value: number) => {
  if (!Number.isFinite(value)) {
    return "—";
  }
  const normalized = currency?.toUpperCase();
  switch (normalized) {
    case "USD":
      return `$${value}`;
    case "EUR":
      return `€${value}`;
    case "GBP":
      return `£${value}`;
    default:
      return normalized ? `${normalized} ${value}` : `$${value}`;
  }
};

export const PricingCard = ({ data, isActive, payType, onCtaClick, className }: PricingCardProps) => {
  const buttonLabel = data.ctaLabel ?? 'Choose plan';
  const priceText = data.priceLabel ?? formatPrice(data.currency, data.price[payType]);

  return (
    <div className={clsx(styles.root, { [styles.active]: isActive }, className)}>
      <div className={styles.header}>
        <p className={styles.title}>{data.label}</p>
        <p className={styles.price}>
          {priceText}
          {!data.priceLabel && <small>/mo</small>}
        </p>
      </div>

      <div className={styles.body}>
        <ul>
          {data.options.map((option) => (
            <li key={option} className={styles.optionsListItem}>
              <CheckIcon className={styles.optionsListItemIcon} viewBox="0 0 15 15" aria-hidden={true} />
              {option}
            </li>
          ))}
        </ul>

        <Button
          color={isActive ? ButtonColor.Purple : ButtonColor.Dark}
          size={UIComponentSize.Large}
          onClick={onCtaClick}
          fullWidth
        >
          {buttonLabel}
        </Button>
      </div>
    </div>
  );
};

export default PricingCard;
