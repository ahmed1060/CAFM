import { HStack, Skeleton, Text } from "@chakra-ui/react";

interface DetailRowProps {
  label: string;
  value?: string | null;
  isLoading: boolean;
  color?: string;
  fontSize?: string;
  props?: React.ComponentProps<typeof HStack>;
}

export const DetailRow = ({
  label,
  value,
  isLoading,
  color, 
  fontSize,
  props,
  
}: DetailRowProps) => {
  return (
    <HStack justify="space-between"  {...props}>
      <Text fontSize="sm" color="gray.500">
        {label}:
      </Text>
      <Skeleton loading={isLoading}>
        <Text fontWeight="medium" fontSize={fontSize} color={color}>
          <bdi>{value || "—"}</bdi>
        </Text>
      </Skeleton>
    </HStack>
  );
};
