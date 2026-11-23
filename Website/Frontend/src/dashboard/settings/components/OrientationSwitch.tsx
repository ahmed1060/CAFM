import BaseSwitch from "@/core/components/ui/form/BaseSwitch";
import {
  Box,
  HStack,
  Text,
  VStack,
  type BoxProps,
  type CardTitleProps,
} from "@chakra-ui/react";

interface OrientationSwitchProps extends Omit<BoxProps, "title" | "onToggle"> {
  title: string;
  description: string;
  checked: boolean;
  onToggle?: (next: boolean) => void;
  titleProps?: CardTitleProps;
  disabled?: boolean;
}

export default function OrientationSwitch({
  title,
  description,
  checked,
  onToggle,
  disabled = false,
  ...props
}: OrientationSwitchProps) {
  return (
    <Box
      w="full"
      borderBottomWidth="1.5px"
      borderColor="gray.200"
      py="3"
      {...props}

    >
      <VStack>
        <HStack w="full" justifyContent="space-between">
          <VStack align="start" gap={0}>
            <Text fontSize="md" fontWeight="medium">
              {title}
            </Text>
            <Text fontSize="sm" color="fg.muted">
              {description}
            </Text>
          </VStack>
          <BaseSwitch
            checked={checked}
            onCheckedChange={(value) => onToggle?.(value.checked)}
            disabled={disabled}
          />
        </HStack>
      </VStack>
    </Box>
  );
}
