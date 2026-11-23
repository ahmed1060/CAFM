import BaseCard from "@/core/components/ui/cards/BaseCard";
import { GridItem, HStack, Icon, SimpleGrid, Text } from "@chakra-ui/react";
import type React from "react";
import { LuCalendar } from "react-icons/lu";

interface AssetScheduleCardProps {
  title: React.ReactNode;
  items: {
    label: string;
    date: string;
  }[];
}

export default function AssetScheduleCard({
  title,
  items,
}: AssetScheduleCardProps) {
  return (
    <BaseCard
      titleProps={{
        display: "flex",
        alignItems: "center",
        gap: "2",
      }}
      title={title}>
      <SimpleGrid columns={{ base: 1, lg: 2 }} pt="4" rowGap={3}>
        {items.map((item, index) => (
          <GridItem key={index}>
            <Text fontWeight="bold" fontSize="xs" color="gray.500" pb="1">
              {item.label}
            </Text>
            <HStack gap={2}>
              <Icon color="gray.500">
                <LuCalendar />
              </Icon>
              <Text fontSize="md">{item.date || " - - -"}</Text>
            </HStack>
          </GridItem>
        ))}
      </SimpleGrid>
    </BaseCard>
  );
}
