import { useEffect, useState } from "react";
import {
  Box,
  Flex,
  Text,
  Input,
  Button,
  Badge,
  Field,
  HStack,
  Stack,
  Icon,
  SimpleGrid,
} from "@chakra-ui/react";
import { LuCalendar, LuRotateCcw } from "react-icons/lu";
import { HiOutlineCalendarDateRange } from "react-icons/hi2";

import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { useSearchParams } from "react-router";
import moment from "moment";
import { useTranslation } from "react-i18next";
import { isRangeTooLong } from "@/core/utils/dateRange";

interface DateRangeFilterProps {
  onApply?: (data: {
    startDate: string;
    endDate: string;
    label?: string;
  }) => void;
  onReset?: () => void;
  startDate?: string;
  endDate?: string;
  props?: React.ComponentProps<typeof Box>;
}

export default function DateRangeFilter({
  onApply,
  onReset,
  startDate: propStartDate,
  endDate: propEndDate,
  props,
}: DateRangeFilterProps) {
  const { t, i18n } = useTranslation();
  const [searchParams] = useSearchParams();
  const [startDate, setStartDate] = useState(
    propStartDate || searchParams.get("start_date") || "",
  );
  const [endDate, setEndDate] = useState(
    propEndDate || searchParams.get("end_date") || "",
  );
  const [isOpen, setIsOpen] = useState(false);

  useEffect(() => {
    if (propStartDate !== undefined) {
      setStartDate(propStartDate);
    }
  }, [propStartDate]);

  useEffect(() => {
    if (propEndDate !== undefined) {
      setEndDate(propEndDate);
    }
  }, [propEndDate]);

  // Set moment locale based on current language
  useEffect(() => {
    moment.locale(i18n.language);
  }, [i18n.language]);

  useEffect(() => {
    setStartDate(searchParams.get("start_date") || "");
    setEndDate(searchParams.get("end_date") || "");
  }, [searchParams]);

  const hasBothDates = startDate !== "" && endDate !== "";
  const isOrderValid = hasBothDates && new Date(endDate) >= new Date(startDate);
  // P1-39: the server refuses a custom range longer than 24 months, so say it here first.
  const isTooLong = isOrderValid && isRangeTooLong(startDate, endDate);
  const isRangeValid = isOrderValid && !isTooLong;

  const handleReset = () => {
    setStartDate("");
    setEndDate("");
    onReset?.();
  };

  const handlePreset = (
    preset: "today" | "this_week" | "this_month" | "this_year",
  ) => {
    const today = moment();
    let start, end;

    switch (preset) {
      case "today":
        start = today.clone().startOf("day");
        end = today.clone().endOf("day");
        break;
      case "this_week":
        start = today.clone().startOf("week");
        end = today.clone().endOf("week");
        break;
      case "this_month":
        start = today.clone().startOf("month");
        end = today.clone().endOf("month");
        break;
      case "this_year":
        start = today.clone().startOf("year");
        end = today.clone().endOf("year");
        break;
      default:
        return;
    }

    setStartDate(start.format("YYYY-MM-DD"));
    setEndDate(end.format("YYYY-MM-DD"));
  };

  const handleApply = () => {
    if (isRangeValid) {
      onApply?.({
        startDate,
        endDate,
        label: `${moment(startDate).format("DD MMM YYYY")} → ${moment(endDate).format("DD MMM YYYY")}`,
      });
    }
  };

  const inputStyles = {
    bg: "gray.50",
    border: "1px solid",
    borderColor: "gray.400",
    _focus: { borderColor: "blue.400", boxShadow: "0 0 0 1px #4299E1" },
    h: "10",
  };
  return (
    <Box w="full" display={"flex"} gap={2} {...props}>
      <Box w="full" display={"flex"} alignItems={"center"} gap={2}>
        <Button
          display="flex"
          alignItems="center"
          justifyContent="start"
          w="full"
          variant={"subtle"}
          onClick={() => setIsOpen(true)}
          rounded="sm">
          <Icon as={HiOutlineCalendarDateRange} size="sm" color={"gray.600"} />
          <Text
            fontSize="sm"
            fontWeight="semibold"
            textAlign="start"
            overflow={"hidden"}
            textOverflow={"ellipsis"}>
            {startDate || endDate
              ? `${startDate ? moment(startDate).format("DD MMM YYYY") : t("date_range_filter.select_range")} → ${endDate ? moment(endDate).format("DD MMM YYYY") : t("date_range_filter.select_range")}`
              : t("date_range_filter.select_range")}
          </Text>
        </Button>
      </Box>
      <BaseDialog
        open={isOpen}
        title={t("date_range_filter.title")}
        onOpenChange={(details) => {
          if (details.open === false) setIsOpen(false);
        }}>
        <Stack gap={4}>
          <SimpleGrid columns={2} gap={2}>
            <Button
              size="sm"
              variant="outline"
              onClick={() => handlePreset("today")}
              colorPalette="cyan">
              {t("date_range_filter.presets.today")}
            </Button>
            <Button
              size="sm"
              variant="outline"
              onClick={() => handlePreset("this_week")}
              colorPalette="blue">
              {t("date_range_filter.presets.this_week")}
            </Button>
            <Button
              size="sm"
              variant="outline"
              onClick={() => handlePreset("this_month")}
              colorPalette="green">
              {t("date_range_filter.presets.this_month")}
            </Button>
            <Button
              size="sm"
              variant="outline"
              onClick={() => handlePreset("this_year")}
              colorPalette="orange">
              {t("date_range_filter.presets.this_year")}
            </Button>
          </SimpleGrid>

          <Flex gap={3} direction={{ base: "column", sm: "row" }}>
            <Field.Root>
              <Field.Label fontSize="xs" color="gray.500">
                {t("date_range_filter.start_date")}
              </Field.Label>
              <Input
                type="date"
                value={startDate}
                onChange={(e) => setStartDate(e.target.value)}
                {...inputStyles}
              />
            </Field.Root>

            <Field.Root>
              <Field.Label fontSize="xs" color="gray.500">
                {t("date_range_filter.end_date")}
              </Field.Label>
              <Input
                type="date"
                value={endDate}
                min={startDate}
                onChange={(e) => setEndDate(e.target.value)}
                {...inputStyles}
              />
            </Field.Root>
          </Flex>

          {hasBothDates && !isOrderValid && (
            <Text color="red.400" fontSize="xs">
              {t("date_range_filter.invalid_range")}
            </Text>
          )}
          {isTooLong && (
            <Text color="red.400" fontSize="xs">
              {t("date_range_filter.too_long_range")}
            </Text>
          )}

          <Box
            bg="whiteAlpha.50"
            p={3}
            borderRadius="md"
            border="1px solid"
            borderColor="gray.400">
            <HStack justify="space-between">
              <HStack gap={2}>
                <LuCalendar
                  size={14}
                  color={isRangeValid ? "cyan.400" : "gray.500"}
                />
                <Text fontSize="sm" fontWeight="medium">
                  {startDate || endDate
                    ? `${startDate ? moment(startDate).format("DD MMM YYYY") : t("date_range_filter.select_range")} → ${endDate ? moment(endDate).format("DD MMM YYYY") : t("date_range_filter.select_range")}`
                    : t("date_range_filter.select_range")}
                </Text>
              </HStack>
              {isRangeValid && (
                <Badge
                  colorPalette="green"
                  variant="subtle"
                  size="sm"
                  borderRadius="full">
                  {t("date_range_filter.valid_range")}
                </Badge>
              )}
            </HStack>
          </Box>

          <Flex gap={2}>
            <Button
              colorPalette="blue"
              size="sm"
              flex={1}
              disabled={!isRangeValid}
              onClick={() => {
                handleApply();
                setIsOpen(false);
              }}>
              {t("date_range_filter.apply_range")}
            </Button>
            <Button
              variant="outline"
              size="sm"
              colorPalette="whiteAlpha"
              onClick={() => {
                handleReset();
              }}>
              <LuRotateCcw size={14} style={{ marginRight: "8px" }} />
              {t("date_range_filter.reset")}
            </Button>
          </Flex>
        </Stack>
      </BaseDialog>
    </Box>
  );
}
