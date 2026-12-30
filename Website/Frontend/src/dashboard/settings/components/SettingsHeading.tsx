import { Heading, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import type { ElementType } from "react";

/** The name of a settings tab and one line that says what it is for. */
export default function SettingsHeading({
  icon,
  title,
  description,
}: {
  icon: ElementType;
  title: string;
  description: string;
}) {
  return (
    <VStack align="start" gap={1} mb={4}>
      <Heading size="lg">
        <HStack>
          <Icon as={icon} color="brand.700" />
          {title}
        </HStack>
      </Heading>
      <Text fontSize="sm" color="fg.muted">
        {description}
      </Text>
    </VStack>
  );
}
