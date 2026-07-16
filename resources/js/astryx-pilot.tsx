import {useState} from 'react';
import {createRoot} from 'react-dom/client';
import {Theme} from '@astryxdesign/core';
import {neutralTheme} from '@astryxdesign/theme-neutral/built';
import {useMediaQuery} from '@astryxdesign/core/hooks';
import {
  Layout,
  LayoutHeader,
  LayoutContent,
  LayoutPanel,
  VStack,
  HStack,
  StackItem,
  Card,
  Section,
} from '@astryxdesign/core/Layout';
import {Text, Heading} from '@astryxdesign/core/Text';
import {Badge} from '@astryxdesign/core/Badge';
import {Avatar} from '@astryxdesign/core/Avatar';
import {Button} from '@astryxdesign/core/Button';
import {TabList, Tab} from '@astryxdesign/core/TabList';
import {Divider} from '@astryxdesign/core/Divider';
import {Link} from '@astryxdesign/core/Link';
import {List, ListItem} from '@astryxdesign/core/List';
import {MetadataList, MetadataListItem} from '@astryxdesign/core/MetadataList';
import {ProgressBar} from '@astryxdesign/core/ProgressBar';
import {Collapsible} from '@astryxdesign/core/Collapsible';
import {Icon} from '@astryxdesign/core/Icon';
import {
  CalendarIcon,
  MapPinIcon,
  TruckIcon,
  PencilSquareIcon,
  ArrowLeftIcon,
  ViewColumnsIcon,
} from '@heroicons/react/24/outline';
import type {CSSProperties} from 'react';

/*
 * BiKuBe × Astryx design-system pilot.
 * Isolated at /experiments/astryx — does not touch Customer OS, Worker OS,
 * Filament, routing, payments, or the database. All order data below is
 * illustrative demo content, not a real BiKuBe order.
 */

const tabsRow: CSSProperties = {marginInline: -12, marginBottom: -16, marginTop: 12};
const itemsList: CSSProperties = {marginInline: -8};

const STOPS = [
  {label: 'Заберите в Narvik Sentrum', detail: 'Kongens gate 8 · этаж 2', time: '13:20', done: true},
  {label: 'В пути к точке доставки', detail: 'Курьер: Sindre A. · Bike', time: '13:34', done: true},
  {label: 'Доставьте в Ballangen', detail: 'Storgata 14', time: '~14:05', done: false},
];

const ITEMS = [
  {name: 'Продуктовый набор (Kiwi)', details: 'Хрупкое: нет\nВес: 4.2 кг', qty: 1},
  {name: 'Аптечный заказ (Vitusapotek)', details: 'Требует подписи получателя', qty: 1},
  {name: 'Пакет документов', details: 'Конверт A4', qty: 2},
];

const SUBTOTAL = 249.0;
const SERVICE_FEE = 39.0;
const TOTAL = SUBTOTAL + SERVICE_FEE;
const fmt = (n: number) => `${n.toFixed(0)} kr`;

const ACTIVITY = [
  {user: 'Система', text: 'заявка №SUP-DEMO принята и оплачена', time: '13:02', changes: ['Оплата подтверждена · Visa ...4471']},
  {user: 'Dispatcher', text: 'назначила курьера Sindre A.', time: '13:11'},
  {user: 'Sindre A.', text: 'забрал заказ в точке отправления', time: '13:20'},
  {user: 'Sindre A.', text: 'в пути, ETA обновлён на 14:05', time: '13:34'},
];

function Bullet() {
  return <Text type="supporting" color="secondary">{'・'}</Text>;
}

function PageHeader({
  activeTab,
  onTabChange,
  isPanelOpen,
  onTogglePanel,
  isNarrow,
}: {
  activeTab: string;
  onTabChange: (v: string) => void;
  isPanelOpen: boolean;
  onTogglePanel: () => void;
  isNarrow: boolean;
}) {
  return (
    <LayoutHeader hasDivider padding={4}>
      <VStack gap={3}>
        <HStack gap={4} vAlign="start">
          <StackItem size="fill">
            <VStack gap={0}>
              <Link href="/experiments/astryx" color="secondary">
                <HStack gap={1} vAlign="center">
                  <Icon icon={ArrowLeftIcon} size="sm" color="inherit" />
                  Все заказы
                </HStack>
              </Link>
              <VStack gap={0}>
                <Heading level={1} maxLines={1}>
                  Заказ #SUP-DEMO
                </Heading>
                <HStack gap={1} vAlign="center" wrap="wrap">
                  <Text type="body" maxLines={1}>{ITEMS.length} позиции</Text>
                  <HStack gap={1} vAlign="center">
                    <Bullet />
                    <Avatar name="Sindre A." size="xsmall" />
                    <Text type="body" maxLines={1}>Sindre A. · курьер</Text>
                  </HStack>
                  <HStack gap={1} vAlign="center">
                    <Bullet />
                    <Badge variant="info" label="В пути" />
                  </HStack>
                  <HStack gap={1} vAlign="center">
                    <Bullet />
                    <Icon icon={CalendarIcon} size="sm" color="secondary" />
                    <Text type="body" maxLines={1}>13 июля 2026</Text>
                  </HStack>
                  <HStack gap={1} vAlign="center">
                    <Bullet />
                    <Icon icon={MapPinIcon} size="sm" color="secondary" />
                    <Text type="body" maxLines={1}>Narvik → Ballangen</Text>
                  </HStack>
                </HStack>
              </VStack>
            </VStack>
          </StackItem>
          {!isNarrow && (
            <HStack gap={2}>
              <Button label="Связаться с курьером" variant="secondary" />
              <Button label="Изменить" variant="secondary" />
            </HStack>
          )}
        </HStack>

        {isNarrow && (
          <HStack gap={2}>
            <StackItem size="fill">
              <VStack hAlign="stretch">
                <Button label="Связаться с курьером" variant="secondary" />
              </VStack>
            </StackItem>
            <StackItem size="fill">
              <VStack hAlign="stretch">
                <Button label="Изменить" variant="secondary" />
              </VStack>
            </StackItem>
          </HStack>
        )}

        <HStack vAlign="center" style={tabsRow}>
          <StackItem size="fill">
            <TabList value={activeTab} onChange={onTabChange} size="lg">
              <Tab value="details" label="Детали" />
              <Tab value="invoice" label="Оплата" />
              <Tab value="timeline" label="Хронология" />
            </TabList>
          </StackItem>
          <Button
            label={isPanelOpen ? 'Скрыть панель' : 'Показать панель'}
            variant="ghost"
            size="md"
            icon={<Icon icon={ViewColumnsIcon} size="sm" />}
            isIconOnly
            onClick={onTogglePanel}
          />
        </HStack>
      </VStack>
    </LayoutHeader>
  );
}

function RouteCard() {
  return (
    <Section>
      <VStack gap={4}>
        <HStack vAlign="center" gap={2} wrap="wrap">
          <StackItem size="fill">
            <HStack gap={2} vAlign="center">
              <Heading level={2}>Маршрут</Heading>
              <Badge variant="info" label="Этап 2 из 3" />
            </HStack>
          </StackItem>
          <Button label="Открыть карту" variant="secondary" icon={<Icon icon={TruckIcon} size="sm" />} />
        </HStack>

        <VStack gap={2}>
          {STOPS.map((stop, i) => (
            <VStack key={i} gap={2}>
              <HStack gap={3} vAlign="start">
                <Badge variant={stop.done ? 'success' : 'neutral'} label={String(i + 1)} />
                <StackItem size="fill">
                  <VStack gap={0}>
                    <Text type="body" weight="bold">{stop.label}</Text>
                    <Text type="supporting" color="secondary">{stop.detail}</Text>
                  </VStack>
                </StackItem>
                <Text type="supporting" color="secondary">{stop.time}</Text>
              </HStack>
              {i < STOPS.length - 1 && <Divider />}
            </VStack>
          ))}
        </VStack>
      </VStack>
    </Section>
  );
}

function ItemsCard() {
  return (
    <Section>
      <VStack gap={4}>
        <HStack vAlign="center" gap={2} wrap="wrap">
          <StackItem size="fill">
            <Heading level={2}>Содержимое заказа</Heading>
          </StackItem>
          <Button label="Печать накладной" variant="ghost" />
        </HStack>

        <List density="spacious" style={itemsList}>
          {ITEMS.map((item, i) => (
            <ListItem
              key={i}
              label={item.name}
              description={
                <VStack gap={0}>
                  {item.details.split('\n').map((line, j) => (
                    <Text key={j} type="supporting" color="secondary">{line}</Text>
                  ))}
                </VStack>
              }
              endContent={
                <Text type="body" weight="bold" maxLines={1}>× {item.qty}</Text>
              }
            />
          ))}
        </List>
      </VStack>
    </Section>
  );
}

function InvoiceCard() {
  return (
    <Section>
      <VStack gap={4}>
        <HStack vAlign="center" gap={2} wrap="wrap">
          <StackItem size="fill">
            <HStack gap={2} vAlign="center">
              <Heading level={2}>Оплата</Heading>
              <Badge variant="success" label="Оплачено" />
            </HStack>
          </StackItem>
          <Button label="Квитанция" variant="secondary" />
        </HStack>

        <MetadataList>
          <MetadataListItem label="Стоимость доставки">
            <HStack>
              <StackItem size="fill"><Text type="body">Base fare</Text></StackItem>
              <Text type="body">{fmt(SUBTOTAL)}</Text>
            </HStack>
          </MetadataListItem>
          <MetadataListItem label="Сервисный сбор">
            <HStack>
              <StackItem size="fill"><Text type="body">Narvik/Ballangen zone</Text></StackItem>
              <Text type="body">{fmt(SERVICE_FEE)}</Text>
            </HStack>
          </MetadataListItem>
          <MetadataListItem label="Итого">
            <HStack>
              <StackItem size="fill" />
              <Text type="body" weight="bold">{fmt(TOTAL)}</Text>
            </HStack>
          </MetadataListItem>
        </MetadataList>

        <Divider />

        <MetadataList>
          <MetadataListItem label="Оплачено картой">
            <HStack>
              <StackItem size="fill"><Text type="body">Visa ...4471</Text></StackItem>
              <Text type="body">{fmt(TOTAL)}</Text>
            </HStack>
          </MetadataListItem>
        </MetadataList>
      </VStack>
    </Section>
  );
}

function TimelineSection() {
  return (
    <Section>
      <VStack gap={4}>
        <Heading level={2}>Хронология</Heading>
        <VStack gap={4}>
          {ACTIVITY.map((item, i) => (
            <HStack key={i} gap={3} vAlign="start">
              <Avatar name={item.user} size="small" />
              <StackItem size="fill">
                <VStack gap={2}>
                  <Card variant="muted" padding={3}>
                    <VStack gap={1}>
                      <Text type="body" weight="bold">{item.user}</Text>
                      <Text type="body">{item.text}</Text>
                      {item.changes && item.changes.map((change, j) => (
                        <HStack key={j} gap={2} vAlign="center">
                          <Icon icon={PencilSquareIcon} size="sm" color="secondary" />
                          <Text type="supporting" color="secondary">{change}</Text>
                        </HStack>
                      ))}
                    </VStack>
                  </Card>
                  <Text type="supporting" color="secondary">{item.time}</Text>
                </VStack>
              </StackItem>
            </HStack>
          ))}
        </VStack>
      </VStack>
    </Section>
  );
}

function PanelContent() {
  return (
    <VStack gap={4}>
      <Collapsible trigger={<Heading level={4}>Заметки</Heading>}>
        <Text type="body">
          Получатель просил оставить у двери, если не открывает. Домофон не работает
          — звонить по телефону.
        </Text>
      </Collapsible>
      <Collapsible trigger={<Heading level={4}>Заказчик</Heading>}>
        <MetadataList>
          <MetadataListItem label="Имя">Ola Nordmann (демо)</MetadataListItem>
          <MetadataListItem label="Адрес">Storgata 14, Ballangen</MetadataListItem>
          <MetadataListItem label="Телефон">+47 900 00 000</MetadataListItem>
        </MetadataList>
      </Collapsible>
      <Collapsible trigger={<Heading level={4}>Курьер сейчас</Heading>}>
        <VStack gap={1}>
          <ProgressBar label="До точки доставки" value={68} variant="accent" isLabelHidden />
          <Text type="body">ETA: 14:05 · осталось ~3.1 км</Text>
        </VStack>
      </Collapsible>
    </VStack>
  );
}

function AstryxPilot() {
  const [activeTab, setActiveTab] = useState('details');
  const isNarrow = useMediaQuery('(max-width: 1024px)');
  const [showSidePanel, setShowSidePanel] = useState(true);

  return (
    <Theme theme={neutralTheme}>
      <Layout
        height="fill"
        contentWidth={1000}
        defaultHasDividers
        header={
          <PageHeader
            activeTab={activeTab}
            onTabChange={setActiveTab}
            isPanelOpen={showSidePanel}
            onTogglePanel={() => setShowSidePanel(v => !v)}
            isNarrow={isNarrow}
          />
        }
        content={
          <LayoutContent role="main">
            <VStack gap={4}>
              <RouteCard />
              <ItemsCard />
              <InvoiceCard />
              <TimelineSection />
            </VStack>
          </LayoutContent>
        }
        end={
          !isNarrow && showSidePanel ? (
            <LayoutPanel width={320} padding={4} role="complementary">
              <PanelContent />
            </LayoutPanel>
          ) : undefined
        }
      />
    </Theme>
  );
}

const rootElement = document.getElementById('astryx-root');
if (!rootElement) {
  throw new Error('Element #astryx-root was not found');
}
createRoot(rootElement).render(<AstryxPilot />);
