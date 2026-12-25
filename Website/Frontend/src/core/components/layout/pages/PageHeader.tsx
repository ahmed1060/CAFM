import { useAppSelector } from "@/core/hooks/redux.hooks";
import { Box, Button, Heading, HStack, Text, VStack } from "@chakra-ui/react";
import type React from "react";
import { LuArrowLeft } from "react-icons/lu";
import { Link } from "react-router";
import { useTranslation } from "react-i18next";

interface PageHeaderProps {
  backButtonLabel: string;
  backButtonTo: string;
  title: string;
  description: string;
  children?: React.ReactNode;
  rightSlot?: React.ReactNode;
}
export default function PageHeader({
  backButtonLabel,
  backButtonTo,
  title,
  description,
  rightSlot,
  children,
}: PageHeaderProps) {
  const { isSubmitting } = useAppSelector((state) => state.saveChanges);
  const { t } = useTranslation();
  return (
    <Box bg="white" p="8" mx={{ base: "0", lg: "-8" }}>
      <HStack wrap="wrap" justifyContent="space-between">
        <VStack alignItems="stretch" gap="3">
          <Box>
            <Button asChild variant="ghost"><Link to={backButtonTo}>
                <LuArrowLeft className="rtl-flip" /> {backButtonLabel}
              </Link></Button>
          </Box>
          <Heading as="h1" fontWeight="bold" fontSize="3xl">
            {title}
          </Heading>
          <Text color="gray.500" fontSize="sm">
            {description}
          </Text>
          <HStack>{children}</HStack>
        </VStack>
        <VStack>
          {rightSlot || (
            <Button form="base-form" loading={isSubmitting} type="submit">
              {t("actions.save")}
            </Button>
          )}
        </VStack>
      </HStack>
    </Box>
  );
}
