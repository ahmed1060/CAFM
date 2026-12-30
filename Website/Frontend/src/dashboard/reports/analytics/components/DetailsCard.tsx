import { useTranslation } from "react-i18next";
import { formatNumber } from "@/core/utils/main.constants";
import { Box, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import type { CardItems } from "../types/analytics.types";

export default function DetailsCard({
  mainColor,
  icon,
  value,
  valueSign,
  description,
  note,
}: CardItems) {
  const { t } = useTranslation();
  return (
    <Box
      mb={"5px"}
      p={5}
      borderRadius="xl"
      bg="white"
      shadow="sm"
      shadowColor={mainColor}
      borderWidth="1px"
      borderColor={`${mainColor}.400`}
      transition="0.2s"
      _hover={{ boxShadow: "md" }}
    >
      <VStack align={"start"} gap={1}>
        <HStack justifyContent="space-between" align={"start"} w={"full"}>
          <Box
            mb={2}
            bg={`${mainColor}.50`}
            py={2}
            px={3.5}
            borderRadius="lg"
            alignContent={"center"}
          >
            <Icon color={`${mainColor}.600`} size="md" as={icon} />
          </Box>
        </HStack>
        <Text fontSize={"2xl"} fontWeight={"bold"}>
          {formatNumber(value) + (valueSign === "min" ? ` ${t("units.min")}` : valueSign)}
        </Text>
        <Text fontSize={"sm"} fontWeight={"medium"}>
          {description}
        </Text>
        {note && <Text fontSize={"xs"}>{note}</Text>}
      </VStack>
    </Box>
  );
}
