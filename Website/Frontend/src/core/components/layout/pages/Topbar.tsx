import { HStack, VStack, Text } from "@chakra-ui/react";
interface TopBarProps {
  title?: string;
  description?: string;
  children?: React.ReactNode;
  props?: React.ComponentProps<typeof HStack>;
}

function TopBar({ props, title, description, children }: TopBarProps) {
  return (
    <HStack w="full" justify="space-between" flexWrap="wrap" p={4} {...props}>
      <VStack align="start" gap={0}>
        <Text as="h1" fontSize={{ base: "2xl", md: "3xl" }} fontWeight="bold">
          {title}
        </Text>
        <Text fontSize="sm" fontWeight="medium" color="fg.muted">
          {description}
        </Text>
      </VStack>
      {children}
    </HStack>
  );
}

export default TopBar;
