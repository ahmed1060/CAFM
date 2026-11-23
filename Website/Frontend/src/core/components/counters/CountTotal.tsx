import { HStack, Text } from "@chakra-ui/react";

export default function CountTotal({
  count,
  total,
}: {
  count: number;
  total: number;
}) {
  return (
    <HStack gap="0">
      <Text fontWeight="bold">{count}</Text>
      <Text color="gray.500">/</Text>
      <Text color="gray.500">{total}</Text>
    </HStack>
  );
}
