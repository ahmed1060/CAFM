import { ColorSwatch, HStack, Text } from "@chakra-ui/react";

export default function LabelBadge({
  label,
  color,
}: {
  label: string;
  color: string;
}) {
  return (
    <HStack alignItems="center">
      <ColorSwatch value={color} rounded="full" size="xs" shadow="none" />
      <Text color="gray.500" textTransform="capitalize">
        {label}
      </Text>
    </HStack>
  );
}
