import { CheckboxCard as ChakraCheckboxCard } from "@chakra-ui/react";
import React from "react";

export interface BaseCheckboxCardProps extends ChakraCheckboxCard.RootProps {
  label?: string;
  description?: string;
  icon?: React.ReactNode;
}

export const BaseCheckboxCard = React.forwardRef<
  HTMLInputElement,
  BaseCheckboxCardProps
>(function BaseCheckboxCard(props, ref) {
  const { label, description, icon, children, ...rest } = props;

  return (
    <ChakraCheckboxCard.Root {...rest}>
      <ChakraCheckboxCard.HiddenInput ref={ref} />
      <ChakraCheckboxCard.Control>
        {icon && <ChakraCheckboxCard.Addon>{icon}</ChakraCheckboxCard.Addon>}
        <ChakraCheckboxCard.Content>
          <ChakraCheckboxCard.Label fontWeight="medium">
            {label}
          </ChakraCheckboxCard.Label>
          {description && (    
            <ChakraCheckboxCard.Description>
              {description}
            </ChakraCheckboxCard.Description>
          )}
          {children}
        </ChakraCheckboxCard.Content>
        <ChakraCheckboxCard.Indicator />
      </ChakraCheckboxCard.Control>
    </ChakraCheckboxCard.Root>
  );
});

export const BaseCheckboxCardRoot = ChakraCheckboxCard.Root;
export const BaseCheckboxCardLabel = ChakraCheckboxCard.Label;
