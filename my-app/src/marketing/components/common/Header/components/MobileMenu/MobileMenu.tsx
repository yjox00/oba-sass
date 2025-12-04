'use client';

import { useState, useRef } from 'react';
import { usePathname } from 'next/navigation';
import Link from 'next/link';
import { useClickAway, useLockBodyScroll, useToggle } from 'react-use';
import clsx from 'clsx';
// Icons
import MenuIcon
  from '@/marketing/components/common/Header/components/MobileMenu/menu.svg';
import CloseIcon
  from '@/marketing/components/common/Header/components/MobileMenu/close.svg';
import StartIcon
  from '@/marketing/components/common/Header/components/MobileMenu/stars.svg';
import RocketIcon
  from '@/marketing/components/common/Header/components/MobileMenu/rocket.svg';
// Components
import { NavItem } from '@/marketing/components/common/Header/types';
// Styles
import styles from './MobileMenu.module.scss';

type MobileMenuProps = {
  items: NavItem[],
};

export const MobileMenu = ({ items }: MobileMenuProps) => {
  const [windowScrollLocked, toggleWindowScrollLocked] = useToggle(false);
  const ref = useRef<HTMLDivElement>(null);
  const pathname = usePathname()

  const [isOpen, setIsOpen] = useState<boolean>(false);

  useLockBodyScroll(windowScrollLocked);

  useClickAway(ref, () => {
    setIsOpen(false);
    toggleWindowScrollLocked(false);
  });

  const handleMenuToggle = () => {
    setIsOpen(!isOpen);
    toggleWindowScrollLocked(!isOpen);
  }

  const handleNavigate = () => {
    setIsOpen(false);
    toggleWindowScrollLocked(false);
  }

  return (
    <div ref={ref} className={styles.root}>
      <button
        className={clsx(styles.button, {
          [styles.open]: isOpen,
        })}
        onClick={handleMenuToggle}
        aria-label={isOpen ? 'Close navigation' : 'Open navigation'}
        aria-expanded={isOpen}
      >
        {isOpen ? (
          <CloseIcon viewBox="0 0 32 32" aria-hidden={true}/>
        ) : (
          <MenuIcon viewBox="0 0 32 32" aria-hidden={true}/>
        )}
      </button>

      <ul className={clsx(styles.menu, {
        [styles.open]: isOpen,
      })}>
        {items?.map(({ label, href, subItems }) => (
          <li key={label}>
            {href ? (
              <Link
                className={clsx(styles.menuItem, {
                  [styles.active]: pathname === href,
                })}
                href={href}
                title={`Go to ${label} page`}
                aria-label={`Link to ${label} page`}
                onClick={handleNavigate}
              >
                <StartIcon
                  className={styles.menuItemIcon}
                  viewBox="0 0 24 24"
                  aria-hidden={true}
                />

                {label}
              </Link>
            ) : (
              <>
              <span className={clsx(styles.menuItem, styles.withSubitems)}>
                <StartIcon
                  className={styles.menuItemIcon}
                  viewBox="0 0 24 24"
                  aria-hidden={true}
                />

                {label}
              </span>

                <ul className={styles.menuSubitemsList}>
                  {subItems?.map(({ label, href }) => (
                    <li key={label}>
                      <Link
                        className={clsx(styles.menuItem, {
                          [styles.active]: href === pathname,
                        })}
                        href={href}
                        title={`Go to ${label} page`}
                        aria-label={`Link to ${label} page`}
                        onClick={handleNavigate}
                      >
                        <RocketIcon
                          className={styles.menuItemIcon}
                          viewBox="0 0 25 25"
                          aria-hidden={true}
                        />

                        {label}
                      </Link>
                    </li>
                  ))}
                </ul>
              </>
            )}
          </li>
        ))}
      </ul>
    </div>
  );
};

export default MobileMenu;
