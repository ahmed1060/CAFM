import {
  Alert,
  Box,
  HStack,
  VStack,
  type AlertRootProps,
} from "@chakra-ui/react";
import React from "react";

export interface BaseAlertProps extends Omit<
  AlertRootProps,
  "children" | "title"
> {
  children: React.ReactNode;
  title?: React.ReactNode;
  hideAlertIndicator?: boolean;
}
export default function BaseAlert({
  children,
  title,
  hideAlertIndicator = false,
  ...props
}: BaseAlertProps) {
  return (
    <Alert.Root status="info" {...props}>
      <VStack alignItems="stretch">
        <HStack>
          {!hideAlertIndicator && <Alert.Indicator />}
          {title && <Alert.Title>{title}</Alert.Title>}
        </HStack>
        <Box>{children}</Box>
      </VStack>
    </Alert.Root>
  );
}
