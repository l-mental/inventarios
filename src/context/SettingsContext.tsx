import React, { createContext, useContext, useState, useEffect, ReactNode } from 'react';

/**
 * Settings Context - Manages regional settings like currency and price formatting.
 */

export interface Currency {
  code: string;
  symbol: string;
  name: string;
}

export const LATAM_CURRENCIES: Currency[] = [
  { code: 'USD', symbol: '$', name: 'Dólar Estadounidense' },
  { code: 'ARS', symbol: '$', name: 'Peso Argentino' },
  { code: 'BOB', symbol: 'Bs', name: 'Boliviano' },
  { code: 'BRL', symbol: 'R$', name: 'Real Brasileño' },
  { code: 'CLP', symbol: '$', name: 'Peso Chileno' },
  { code: 'COP', symbol: '$', name: 'Peso Colombiano' },
  { code: 'CRC', symbol: '₡', name: 'Colón Costarricense' },
  { code: 'CUP', symbol: '$', name: 'Peso Cubano' },
  { code: 'DOP', symbol: '$', name: 'Peso Dominicano' },
  { code: 'SVC', symbol: '$', name: 'Colón Salvadoreño' },
  { code: 'GTQ', symbol: 'Q', name: 'Quetzal Guatemalteco' },
  { code: 'HNL', symbol: 'L', name: 'Lempira Hondureño' },
  { code: 'MXN', symbol: '$', name: 'Peso Mexicano' },
  { code: 'NIO', symbol: 'C$', name: 'Córdoba Nicaragüense' },
  { code: 'PAB', symbol: 'B/.', name: 'Balboa Panameño' },
  { code: 'PYG', symbol: '₲', name: 'Guaraní Paraguayo' },
  { code: 'PEN', symbol: 'S/', name: 'Sol Peruano' },
  { code: 'UYU', symbol: '$', name: 'Peso Uruguayo' },
  { code: 'VES', symbol: 'Bs.S', name: 'Bolívar Soberano' },
];

interface SettingsContextType {
  currency: Currency;
  setCurrency: (currency: Currency) => void;
  formatPrice: (price: number) => string;
  settings: Record<string, string>;
  updateSetting: (key: string, value: string) => void;
}

const USD_CURRENCY: Currency =
  LATAM_CURRENCIES.find(c => c.code === 'USD') || { code: 'USD', symbol: '$', name: 'Dólar Estadounidense' };

const DEFAULT_SYSTEM_SETTINGS: Record<string, string> = {
  company_name: 'AgroPartes Tractores S.R.L.',
  company_nit: '1028495021',
  currency: 'USD',
  phone: '77889900',
  address: 'Av. Agrícola Km 4, Zona Talleres Maquinaria Pesada',
  tax_percentage: '13',
  company_website: 'www.montanotractor.com',
};

const SettingsContext = createContext<SettingsContextType | undefined>(undefined);

export function SettingsProvider({ children }: { children: ReactNode }) {
  const [currency, setCurrencyState] = useState<Currency>(USD_CURRENCY);
  const [settings, setSettingsState] = useState<Record<string, string>>(DEFAULT_SYSTEM_SETTINGS);

  useEffect(() => {
    // Ensure system always uses USD ($) and never Bolivianos (Bs)
    setCurrencyState(USD_CURRENCY);
    localStorage.setItem('app_currency', JSON.stringify(USD_CURRENCY));

    const savedSettings = localStorage.getItem('app_system_settings');
    if (savedSettings) {
      try {
        const parsed = JSON.parse(savedSettings);
        const migrated = {
          ...DEFAULT_SYSTEM_SETTINGS,
          ...parsed,
          currency: 'USD',
        };
        setSettingsState(migrated);
        localStorage.setItem('app_system_settings', JSON.stringify(migrated));
      } catch (e) {
        console.error('Failed to parse saved system settings', e);
      }
    }
  }, []);

  const setCurrency = (newCurrency: Currency) => {
    const target = newCurrency.code === 'BOB' ? USD_CURRENCY : newCurrency;
    setCurrencyState(target);
    localStorage.setItem('app_currency', JSON.stringify(target));
  };

  const updateSetting = (key: string, value: string) => {
    setSettingsState(prev => {
      const updated = { ...prev, [key]: value };
      localStorage.setItem('app_system_settings', JSON.stringify(updated));
      return updated;
    });
  };

  const formatPrice = (price: number) => {
    const num = Number(price || 0);
    return `$${num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  };

  return (
    <SettingsContext.Provider value={{ currency, setCurrency, formatPrice, settings, updateSetting }}>
      {children}
    </SettingsContext.Provider>
  );
}

export function useSettings() {
  const context = useContext(SettingsContext);
  if (context === undefined) {
    throw new Error('useSettings must be used within a SettingsProvider');
  }
  return context;
}
