import {
  SimpleGrid,
  Text,
  VStack,
  HStack,
  Avatar,
  Badge,
  Icon,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuMapPin } from "react-icons/lu";
import type { UsersType } from "@/dashboard/users/types/users.types";
import { FiTool } from "react-icons/fi";
import { FaRegCircleCheck } from "react-icons/fa6";
import { keyboardClick } from "@/core/utils/a11y";

interface TechnicianGridProps {
  technicians: UsersType[];
  onSelect: (technician: UsersType) => void;
  selectedId: number | null;
  /** Who has the work now: shown, but can't be chosen again (CC-25). */
  currentId?: number;
  isLoading?: boolean;
}

export default function TechnicianGrid({
  technicians,
  onSelect,
  selectedId,
  currentId,
}: TechnicianGridProps) {
  const { i18n } = useTranslation();
  const lang = i18n.language as "ar" | "en";

  return (
    <SimpleGrid columns={{ base: 1, md: 1, lg: 2 }} gap={6} w="full">
      {technicians.map((tech) => (
        <TechnicianCard
          key={tech.id}
          technician={tech}
          isSelected={selectedId === tech.id}
          isCurrent={currentId === tech.id}
          onClick={() => onSelect(tech)}
          lang={lang}
        />
      ))}
    </SimpleGrid>
  );
}

interface TechnicianCardProps {
  technician: UsersType;
  isSelected: boolean;
  isCurrent: boolean;
  onClick: () => void;
  lang: "ar" | "en";
}

function TechnicianCard({
  technician,
  isSelected,
  isCurrent,
  onClick,
  lang,
}: TechnicianCardProps) {
  const { t } = useTranslation("requests");
  return (
    <VStack
      align="stretch"
      gap={0}
      cursor={isCurrent ? "not-allowed" : "pointer"}
      opacity={isCurrent ? 0.6 : 1}
      aria-disabled={isCurrent}
      aria-pressed={isSelected}
      {...(isCurrent ? {} : { ...keyboardClick, onClick })}
      transition="all 0.2s"
      borderColor={isSelected ? "brand.600" : "gray.100"}
      borderWidth="2px"
      rounded="xl"
      bg={isSelected ? "brand.50" : "bg"}
      _hover={isCurrent ? undefined : { bg: "brand.50", borderColor: "brand.600" }}
      p={4}
      overflow="hidden"
      pos="relative">
      <HStack gap={4} alignItems="start" justifyContent="space-between">
        <HStack alignItems="start">
          <Avatar.Root size="lg" bg="brand.500" color="white">
            <Avatar.Fallback name={technician.full_name || "N/A"} />
          </Avatar.Root>
          <VStack align="flex-start" gap={0}>
            <Text fontWeight="medium" fontSize="lg" lineClamp={1}>
              {technician.full_name || "- - -"}
            </Text>
            <HStack fontSize="xs" color="gray.500" gap="1">
              <FiTool />
              {technician.departments?.length
                ? technician.departments
                    .map((d) => (typeof d.name === "string" ? d.name : d.name?.[lang] || d.name?.en))
                    .filter(Boolean)
                    .join(" · ")
                : typeof technician.department_name === "string"
                  ? technician.department_name
                  : technician?.department_name?.[lang] || technician?.department_name?.en || "- - -"}
            </HStack>
            <HStack fontSize="xs" color="gray.500" gap="1">
              <LuMapPin />
              <Text textOverflow="ellipsis">
                {technician.sites.map((site) => site.name).join(", ") ||
                  "- - -"}
              </Text>
            </HStack>
          </VStack>
        </HStack>
        <Badge colorPalette={isCurrent ? "gray" : "green"} variant="subtle" size="sm">
          {isCurrent ? t("corrective.assign.current_technician") : t("corrective.assign.available")}
        </Badge>
      </HStack>

      <VStack p={4} align="stretch" gap={3}>
        <HStack borderTop="1px solid {colors.gray.100}" gap="20" pt="4">
          <VStack alignItems="start">
            <Text color="gray.500" fontSize="xs">
              {t("corrective.assign.active_work_orders")}
            </Text>
            <Text>{technician?.active_corrective_work_orders || "- - -"}</Text>
          </VStack>
          <VStack alignItems="start">
            <Text color="gray.500" fontSize="xs">
              {t("corrective.assign.completion_rate")}
            </Text>
            <Text>{technician?.corrective_completion_rate || "- - -"}</Text>
          </VStack>
        </HStack>
        {isSelected && (
          <HStack
            justify="space-between"
            borderTop="1px solid {colors.gray.100}"
            pt="3">
            <HStack gap={1} color="brand.700">
              <Icon as={FaRegCircleCheck} />
              <Text fontSize="md" fontWeight="semibold">
                {t("corrective.assign.selected")}
              </Text>
            </HStack>
          </HStack>
        )}
      </VStack>
    </VStack>
  );
}
