import { RadioCard as ChakraRadioCard } from "@chakra-ui/react";
import React from "react";

export interface BaseRadioCardProps extends ChakraRadioCard.ItemProps {
  label?: string;
  description?: string;
  icon?: React.ReactNode;
  hideIndicator?: boolean;
}

export const BaseRadioCard = React.forwardRef<
  HTMLDivElement,
  BaseRadioCardProps
>(function BaseRadioCard(props, ref) {
  const { label, description, icon, children, hideIndicator, ...rest } = props;

  return (
    <ChakraRadioCard.Item {...rest} ref={ref}>
      <ChakraRadioCard.ItemHiddenInput />
      <ChakraRadioCard.ItemControl>
        {icon && (
          <ChakraRadioCard.ItemAddon>{icon}</ChakraRadioCard.ItemAddon>
        )}
        <ChakraRadioCard.ItemContent>
          <ChakraRadioCard.ItemText fontWeight="medium">
            {label}
          </ChakraRadioCard.ItemText>
          {description && (
            <ChakraRadioCard.ItemDescription>
              {description}
            </ChakraRadioCard.ItemDescription>
          )}
          {children}
        </ChakraRadioCard.ItemContent>
        {!hideIndicator && <ChakraRadioCard.ItemIndicator />}
      </ChakraRadioCard.ItemControl>
    </ChakraRadioCard.Item>
  );
});

export const BaseRadioCardRoot = ChakraRadioCard.Root;
export const BaseRadioCardLabel = ChakraRadioCard.Label;
