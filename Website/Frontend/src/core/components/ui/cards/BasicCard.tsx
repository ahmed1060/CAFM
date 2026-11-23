import {
  Card,
  Center,
  HStack,
  Icon,
  Text,
  VStack,
  type TextProps,
} from "@chakra-ui/react";
import BaseLoader from "../loaders/BaseLoader";

interface BasicCardProps {
  title?: string;
  value?: string;
  icon?: React.ReactNode;
  iconBg?: string;
  iconColor?: string;
  valueColors?: TextProps["color"];
  isLoading?: boolean;
}
export default function BasicCard({
  title,
  value,
  icon,
  iconBg,
  iconColor,
  valueColors,
  isLoading,
}: BasicCardProps) {
  return (
    <Card.Root border="none" shadow="xs" bg="bg">
      <Card.Body>
        <HStack gap="3">
          {icon && (
            <Center bg={iconBg} w="12" h="12" borderRadius="xl">
              <Icon color={iconColor} size="lg">
                {icon}
              </Icon>
            </Center>
          )}
          <VStack align="start" gap="0">
            <Text fontSize={icon ? "xs" : "sm"} color="gray.500">
              {title}
            </Text>
            <Text
              as="span"
              fontSize="2xl"
              fontWeight="bold"
              color={valueColors}
            >
              {isLoading ? <BaseLoader /> : value}
            </Text>
          </VStack>
        </HStack>
      </Card.Body>
    </Card.Root>
  );
}
