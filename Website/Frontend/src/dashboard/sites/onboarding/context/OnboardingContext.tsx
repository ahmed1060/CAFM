/* eslint-disable react-refresh/only-export-components -- a provider and its hook belong together */
import { createContext, useContext, useState, type ReactNode } from "react";

interface OnboardingContextType {
  companyId: string | null;
  setCompanyId: (id: string | null) => void;
}

const OnboardingContext = createContext<OnboardingContextType | undefined>(undefined);

export const OnboardingProvider = ({ children }: { children: ReactNode }) => {
  const [companyId, setCompanyId] = useState<string | null>(null);

  return (
    <OnboardingContext.Provider value={{ companyId, setCompanyId }}>
      {children}
    </OnboardingContext.Provider>
  );
};

export const useOnboardingContext = () => {
  const context = useContext(OnboardingContext);
  if (context === undefined) {
    throw new Error("useOnboardingContext must be used within an OnboardingProvider");
  }
  return context;
};
