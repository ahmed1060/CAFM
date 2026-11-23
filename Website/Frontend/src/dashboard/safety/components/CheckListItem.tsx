import { Badge, HStack, Text } from "@chakra-ui/react";
import BaseCheckbox from "@/core/components/ui/form/BaseCheckbox";
interface CheckListProps {
  number: number;
  name: string;
  status: string;
  colorPalette?: string;
}
export default function CheckListItem({
  number,
  name,
  status,
  colorPalette = "blue",
}: CheckListProps) {
  return (
    <HStack
      bg={`${colorPalette}.50`}
      border={`1px solid ${colorPalette}.100`}
      p="2"
      borderRadius="md"
      justifyContent="space-between"
    >
      <HStack w={"full"} overflow="hidden">
        <BaseCheckbox disabled />
        <Text fontSize="sm" color="gray.500">
          #{number}
        </Text>
        <Text
          maxW={"65%"}
          overflow="hidden"
          textOverflow="ellipsis"
          whiteSpace="nowrap"
        >
          {name}
        </Text>
      </HStack>
      <Badge colorPalette={colorPalette} textTransform="capitalize">{status}</Badge>
    </HStack>
  );
}
